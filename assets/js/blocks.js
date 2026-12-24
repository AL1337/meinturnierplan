/**
 * Block editor: the "Tournament Table" and "Matches" blocks.
 *
 * A block shows a saved table / match list, or any tournament by its ID. The
 * source is chosen in the placeholder and can be changed in the sidebar; the
 * canvas shows the real embed, rendered by PHP. A tournament shown by its ID
 * can borrow the look of a saved post. Texts, REST paths and the language list
 * are localized by PHP as window.mtrnBlocks.
 *
 * @package MeinTurnierplan
 * @since   1.4.0
 * @version 1.5.0
 */

(function(wp) {
  'use strict';

  const { registerBlockType } = wp.blocks;
  const { createElement: el, Fragment, useEffect, useState } = wp.element;
  const { Button, Disabled, Notice, PanelBody, Placeholder, SelectControl, TextControl } = wp.components;
  const { InspectorControls, useBlockProps } = wp.blockEditor;
  const { addQueryArgs } = wp.url;
  const apiFetch = wp.apiFetch;
  const ServerSideRender = wp.serverSideRender;

  const config = window.mtrnBlocks || {};
  const types = config.types || {};
  const i18n = config.i18n || {};

  const icon = el('svg', { width: 24, height: 24, viewBox: '0 0 24 24' },
    el('path', {
      d: 'M3 3h18v18H3V3zm2 2v14h14V5H5zm2 2h10v2H7V7zm0 4h10v2H7v-2zm0 4h10v2H7v-2z',
      fill: 'currentColor'
    })
  );

  // Answers are shared by all blocks on the page; failed requests are not kept
  const requests = {};
  function fetchOnce(path) {
    if (!requests[path]) {
      requests[path] = apiFetch({ path: path }).catch(function(error) {
        delete requests[path];
        throw error;
      });
    }
    return requests[path];
  }

  function fetchTournament(id) {
    return fetchOnce(addQueryArgs(config.tournamentPath, { id: id, language: config.defaultLanguage }));
  }

  function errorMessage(error) {
    // Our own REST errors carry a translated message
    return error && /^mtrn_/.test(error.code || '') && error.message ? error.message : i18n.unreachable;
  }

  // State of one request: { data } once answered, { error } when it failed, {} before
  function useRequest(key, request) {
    const [state, setState] = useState({});

    useEffect(function() {
      let current = true;
      setState({});
      if (key) {
        request().then(function(data) {
          if (current) {
            setState({ data: data });
          }
        }, function(error) {
          if (current) {
            setState({ error: error });
          }
        });
      }
      return function() {
        current = false;
      };
    }, [key]);

    return state;
  }

  // Select options for the saved posts, with an entry for "none"
  function savedPostOptions(posts, emptyLabel, selectedId, selectedName) {
    const options = [{ value: '', label: emptyLabel }].concat((posts.data || []).map(function(post) {
      return { value: post.id, label: post.title || '#' + post.id };
    }));
    if (selectedId && !options.some(option => option.value === String(selectedId))) {
      // Still loading, or the post is not published any more
      options.push({ value: String(selectedId), label: selectedName || '#' + selectedId });
    }
    return options;
  }

  /**
   * Choose a saved post, or enter a Tournament ID
   */
  function SourceControls(props) {
    const { block, attributes, setAttributes } = props;
    const { tableId, tableName, tournamentId, language } = attributes;
    const posts = useRequest(block.postsPath, () => fetchOnce(block.postsPath));
    const [draft, setDraft] = useState(tournamentId);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');

    // Follow undo, redo and a change made in the other place these controls appear
    useEffect(function() {
      setDraft(tournamentId);
      setError('');
    }, [tournamentId]);

    const selectPost = function(value) {
      const post = (posts.data || []).find(item => item.id === value);
      setAttributes({ tableId: value, tableName: post ? post.title : '', tournamentId: '', language: '', group: '', styleId: '' });
    };

    const showTournament = function(event) {
      event.preventDefault();
      const id = draft.trim();
      if (!id || busy) {
        return;
      }

      const use = function() {
        setBusy(false);
        setDraft(id);
        if (id !== tournamentId) {
          setAttributes({ tournamentId: id, language: language || config.defaultLanguage, group: '', tableId: '', tableName: '' });
        }
      };

      setBusy(true);
      setError('');
      fetchTournament(id).then(use, function(reason) {
        if (reason && reason.code === 'mtrn_tournament_not_found') {
          setBusy(false);
          setError(errorMessage(reason));
        } else {
          use(); // The ID cannot be checked right now, which does not make it wrong
        }
      });
    };

    // Fixed width, so the fields do not jump when an error appears
    return el('div', { className: 'mtrn-block-source', style: { width: '100%', maxWidth: '480px' } },
      el(SelectControl, {
        __nextHasNoMarginBottom: true,
        __next40pxDefaultSize: true,
        label: block.selectLabel,
        value: String(tableId || ''),
        options: savedPostOptions(posts, block.selectEmpty, tableId, tableName),
        help: posts.error ? i18n.listFailed : undefined,
        onChange: selectPost
      }),
      // Own layout: WordPress styles forms inside a placeholder as a flex row
      el('form', { onSubmit: showTournament, style: { display: 'block', width: '100%', marginTop: '16px' } },
        // Field and button share a line; where that is too narrow (sidebar), the button wraps
        el('div', { style: { display: 'flex', flexWrap: 'wrap', alignItems: 'flex-end', gap: '8px' } },
          el('div', { style: { flex: '1 1 160px' } },
            el(TextControl, {
              __nextHasNoMarginBottom: true,
              __next40pxDefaultSize: true,
              label: i18n.enterId,
              value: draft,
              autoComplete: 'off',
              style: { height: '40px', margin: 0 },
              onChange: function(value) {
                setDraft(value);
                setError('');
              }
            })
          ),
          el(Button, {
            variant: 'secondary',
            type: 'submit',
            isBusy: busy,
            disabled: busy || !draft.trim(),
            style: { height: '40px', margin: 0 }
          }, i18n.show)
        ),
        error && el('div', { style: { marginTop: '8px' } },
          el(Notice, { status: 'error', isDismissible: false }, error)
        )
      )
    );
  }

  /**
   * Language, group and style of a tournament entered by its ID
   */
  function TournamentControls(props) {
    const { block, attributes, setAttributes } = props;
    const { tournamentId, language, group, styleId } = attributes;
    const tournament = useRequest(tournamentId, () => fetchTournament(tournamentId));
    const posts = useRequest(block.postsPath, () => fetchOnce(block.postsPath));

    const groupOptions = [{ value: '', label: block.groupEmpty }];
    if (tournament.data) {
      tournament.data.groups.forEach(function(name, index) {
        groupOptions.push({ value: String(index + 1), label: i18n.groupName.replace('%s', name) });
      });
      if (tournament.data.hasFinalRound) {
        groupOptions.push({ value: '90', label: i18n.finalRound });
      }
    }
    if (group && !groupOptions.some(option => option.value === group)) {
      groupOptions.push({ value: group, label: i18n.groupName.replace('%s', group) });
    }

    let status = i18n.loading;
    if (tournament.error) {
      status = errorMessage(tournament.error);
    } else if (tournament.data) {
      status = tournament.data.name;
    }

    return el(PanelBody, { title: status },
      tournament.error && el(Notice, { status: 'warning', isDismissible: false }, status),
      el(SelectControl, {
        __nextHasNoMarginBottom: true,
        __next40pxDefaultSize: true,
        label: i18n.language,
        value: language || 'en',
        options: config.languages,
        onChange: value => setAttributes({ language: value })
      }),
      el('div', { style: { marginTop: '16px' } },
        el(SelectControl, {
          __nextHasNoMarginBottom: true,
          __next40pxDefaultSize: true,
          label: i18n.group,
          value: group,
          options: groupOptions,
          onChange: value => setAttributes({ group: value })
        })
      ),
      el('div', { style: { marginTop: '16px' } },
        el(SelectControl, {
          __nextHasNoMarginBottom: true,
          __next40pxDefaultSize: true,
          label: i18n.style,
          value: String(styleId || ''),
          options: savedPostOptions(posts, i18n.styleDefault, styleId),
          help: posts.error ? i18n.listFailed : block.styleHelp,
          onChange: value => setAttributes({ styleId: value })
        })
      )
    );
  }

  Object.keys(types).forEach(function(type) {
    const block = types[type];

    // Attributes, supports and category come from block.json
    registerBlockType(block.name, {
      title: block.title,
      icon: icon,
      description: block.description,

      edit: function(props) {
        const { attributes, setAttributes } = props;
        const { tableId, tournamentId, language, group, styleId } = attributes;
        const blockProps = useBlockProps();
        const isSaved = Number(tableId) > 0;
        const controls = { block: block, attributes: attributes, setAttributes: setAttributes };

        if (!isSaved && !tournamentId) {
          return el('div', blockProps,
            el(Placeholder, { icon: icon, label: block.title, instructions: block.description },
              el(SourceControls, controls)
            )
          );
        }

        return el(Fragment, null,
          el(InspectorControls, null,
            !isSaved && el(TournamentControls, controls),
            el(PanelBody, { title: i18n.source },
              el(SourceControls, controls)
            )
          ),
          el('div', blockProps,
            // Disabled: a click selects the block instead of landing in the embed
            el(Disabled, null,
              el(ServerSideRender, {
                block: block.name,
                attributes: isSaved ? { tableId: String(tableId) } : { tournamentId: tournamentId, language: language, group: group, styleId: styleId }
              })
            )
          )
        );
      },

      // Dynamic block: rendered by PHP
      save: function() {
        return null;
      }
    });
  });

})(window.wp);
