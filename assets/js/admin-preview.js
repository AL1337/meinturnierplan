/**
 * Edit screen of a tournament table or match list
 *
 * The page is printed with the saved settings only. This script looks the
 * tournament up once, fills the group / participant selects, shows the
 * options the tournament supports and reports a wrong Tournament ID. Changes
 * to the form refresh the preview, one request per change. Driven by
 * mtrnPreviewConfig.
 *
 * @package MeinTurnierplan
 * @since   1.4.0
 * @version 1.5.0
 */

(function($, wp) {
  'use strict';

  var config = window.mtrnPreviewConfig || {};
  var options = config.options || [];
  var i18n = config.i18n || {};
  var isMatches = config.type === 'matches';

  // Wait until the user pauses: typing, dragging a slider and picking a
  // colour all fire many events for one change
  var PREVIEW_DELAY = 400;
  var TOURNAMENT_DELAY = 500;

  var previewTimer = null;
  var previewRequest = null;    // AbortController of the running request
  var shownValues = null;       // form values of the preview on screen (or on its way)
  var formTouched = false;
  var scrollKeeper = null;      // set while a new preview waits to get its scroll position back

  var tournamentTimer = null;
  var tournamentRequest = 0;    // number of the latest lookup, older answers are ignored
  var tournamentPending = false; // the ID changed and is not checked yet
  var tournamentMissing = false; // the service does not know the ID

  // The user's own choice. It survives an ID that lacks the group or team,
  // for example while an ID is being typed.
  var chosen = { group: '', participant: '-1' };

  function fieldValue(id) {
    return $('#' + id).val() || '';
  }

  function tournamentId() {
    return fieldValue('mtrn_tournament_id').trim();
  }

  function errorMessage(error) {
    // Our own REST errors carry a translated message
    return error && /^mtrn_/.test(error.code || '') && error.message ? error.message : i18n.unreachable;
  }

  /* ---------------------------------------------------------------- Preview */

  function formValues() {
    var values = {};

    options.forEach(function(option) {
      if (option.kind === 'size') {
        return; // reported by the embed itself
      }
      if (option.kind === 'flag' || option.kind === 'wrap') {
        values[option.key] = $('#' + option.field).is(':checked') ? '1' : '0';
      } else {
        values[option.key] = fieldValue(option.field);
      }
      if (option.opacityField) {
        values[option.opacityKey] = fieldValue(option.opacityField);
      }
    });

    return values;
  }

  function showPreviewMessage(title, text) {
    $('#mtrn-preview').empty().append(
      $('<div class="mtrn-empty-preview"></div>').append(title ? $('<strong></strong>').text(title) : null, document.createTextNode(text))
    );
  }

  /**
   * Replace the preview and keep its scroll position. A new embed starts low
   * and grows once it reports its size (see frontend.js), so the position is
   * restored at that moment.
   */
  function showPreview(html) {
    var box = document.getElementById('mtrn-preview');
    var position = { top: box.scrollTop, left: box.scrollLeft };

    if (scrollKeeper) {
      position = scrollKeeper.position; // the previous preview never got that far
      scrollKeeper.observer.disconnect();
      scrollKeeper = null;
    }

    $(box).html(html);

    var embed = box.querySelector('iframe');
    if (!embed || !window.ResizeObserver || (!position.top && !position.left)) {
      return;
    }

    var observer = new ResizeObserver(function() {
      if (embed.getAttribute('data-mtrn-sized') === 'true') {
        observer.disconnect();
        scrollKeeper = null;
        box.scrollTop = position.top;
        box.scrollLeft = position.left;
      }
    });
    scrollKeeper = { observer: observer, position: position };
    observer.observe(embed);
  }

  function updatePreview() {
    clearTimeout(previewTimer);

    if (typeof window.updateShortcode === 'function') {
      window.updateShortcode();
    }
    if (tournamentPending || tournamentMissing) {
      return;
    }

    var values = formValues();
    var fingerprint = JSON.stringify(values);
    if (fingerprint === shownValues) {
      return;
    }
    if (previewRequest) {
      previewRequest.abort();
    }

    var request = new AbortController();
    previewRequest = request;
    shownValues = fingerprint;

    wp.apiFetch({
      path: config.previewPath,
      method: 'POST',
      data: { values: values },
      signal: request.signal
    }).then(function(response) {
      if (request === previewRequest) {
        showPreview(response.html);
      }
    }, function() {
      if (request === previewRequest) {
        shownValues = null; // the next change tries again
        showPreviewMessage('', i18n.previewFailed);
      }
    });
  }

  function schedulePreview() {
    formTouched = true;
    clearTimeout(previewTimer);
    previewTimer = setTimeout(updatePreview, PREVIEW_DELAY);
  }

  /* ------------------------------------------------------------- Tournament */

  function showStatus(kind, text) {
    $('#mtrn_tournament_id_status')
      .removeClass('is-loading is-found is-error')
      .addClass(kind ? 'is-' + kind : '')
      .text(text || '');
    $('#mtrn_tournament_id').attr('aria-invalid', kind === 'error' && tournamentMissing ? 'true' : null);
  }

  function showRow(id, visible) {
    $('#' + id).toggleClass('mtrn-field-hidden', !visible);
  }

  function showConditionalRows(features) {
    options.forEach(function(option) {
      if (option.condition) {
        showRow(option.field + '_row', !!features[option.condition]);
      }
    });
  }

  // Returns false when the wanted value is not in the list any more
  function fillSelect(id, items, wanted) {
    var $select = $('#' + id).empty();
    items.forEach(function(item) {
      $select.append($('<option></option>').val(item[0]).text(item[1]));
    });

    var found = items.some(function(item) {
      return item[0] === wanted;
    });
    $select.val(found ? wanted : items[0][0]);
    return found || wanted === '';
  }

  function fillGroups(tournament) {
    var items = [];

    if (isMatches) {
      items.push(['', i18n.allMatches]);
    } else if (!tournament.groups.length) {
      items.push(['', i18n.default]);
    }
    tournament.groups.forEach(function(name, index) {
      items.push([String(index + 1), i18n.group.replace('%s', name)]);
    });
    if (tournament.hasFinalRound) {
      items.push(['90', i18n.finalRound]);
    }

    return fillSelect('mtrn_group', items, chosen.group);
  }

  function fillParticipants(tournament) {
    if (!isMatches) {
      return true;
    }
    return fillSelect('mtrn_participant', [['-1', i18n.all]].concat(tournament.participants.map(function(team) {
      return [team.displayId, team.name];
    })), chosen.participant);
  }

  function setBusy(busy, $button) {
    $('.mtrn-refresh-button').prop('disabled', busy);
    $('.mtrn-refresh-button .dashicons').removeClass('dashicons-update-alt-rotating');
    if (busy && $button) {
      $button.find('.dashicons').addClass('dashicons-update-alt-rotating');
    }
  }

  function showTemporaryMessage(type, message, $row) {
    $('.mtrn-temporary-message-row').remove();

    var $message = $('<div class="notice mtrn-temporary-message"></div>').addClass('notice-' + type).append($('<p></p>').text(message));
    var $messageRow = $('<tr class="mtrn-temporary-message-row"><td colspan="2"></td></tr>');
    $messageRow.find('td').append($message);
    $row.after($messageRow);

    setTimeout(function() {
      $message.fadeOut(function() {
        $messageRow.remove();
      });
    }, 3000);
  }

  /**
   * Look the tournament up and adapt the form to it.
   *
   * @param {jQuery} [$refreshButton] The refresh button that was clicked; skips the server's cache.
   */
  function loadTournament($refreshButton) {
    var id = tournamentId();
    var request = ++tournamentRequest;
    var firstLoad = !tournamentPending && !$refreshButton;

    clearTimeout(tournamentTimer);

    if (!id) {
      tournamentPending = false;
      tournamentMissing = false;
      setBusy(false);
      showStatus('');
      showRow('mtrn_group_field_row', false);
      showConditionalRows({});
      fillParticipants({ participants: [] });
      updatePreview();
      return;
    }

    setBusy(true, $refreshButton);
    showStatus('loading', i18n.loading);

    var query = { id: id, language: fieldValue('mtrn_language') || 'en' };
    if ($refreshButton) {
      query.refresh = 1;
    }

    wp.apiFetch({ path: wp.url.addQueryArgs(config.tournamentPath, query) }).then(function(tournament) {
      if (request !== tournamentRequest) {
        return;
      }
      tournamentPending = false;
      tournamentMissing = false;
      setBusy(false);
      showStatus('found', tournament.name);
      showRow('mtrn_group_field_row', true);
      showConditionalRows(tournament.features);

      var groupKept = fillGroups(tournament);
      var participantKept = fillParticipants(tournament);

      if ($refreshButton) {
        reportRefresh($refreshButton, tournament);
      }
      if (firstLoad && !formTouched && groupKept && participantKept) {
        // The page already shows the preview for the saved settings
        shownValues = JSON.stringify(formValues());
      }
      updatePreview();
    }, function(error) {
      if (request !== tournamentRequest) {
        return;
      }
      tournamentPending = false;
      tournamentMissing = !!error && error.code === 'mtrn_tournament_not_found';
      setBusy(false);
      showStatus('error', errorMessage(error));

      // Unknown ID: nothing to choose from. Service down: keep the saved choices usable.
      showRow('mtrn_group_field_row', !tournamentMissing);
      if (tournamentMissing) {
        showConditionalRows({});
        if (previewRequest) {
          previewRequest.abort();
          previewRequest = null;
        }
        shownValues = null;
        showPreviewMessage(i18n.notFoundTitle, errorMessage(error));
      }
      if ($refreshButton) {
        showTemporaryMessage('error', errorMessage(error), $refreshButton.closest('tr'));
      }
      updatePreview();
    });
  }

  function reportRefresh($button, tournament) {
    var isGroups = $button.is('#mtrn_refresh_groups');
    var count = isGroups ? tournament.groups.length + (tournament.hasFinalRound ? 1 : 0) : tournament.participants.length;
    var message = isGroups
      ? (count ? i18n.groupsRefreshed : i18n.noGroupsFound)
      : (count ? i18n.participantsRefreshed : i18n.noParticipantsFound);

    showTemporaryMessage(count ? 'success' : 'info', message, $button.closest('tr'));
  }

  /* ------------------------------------------------------------------ Setup */

  $(function() {
    chosen.group = fieldValue('mtrn_group');
    chosen.participant = fieldValue('mtrn_participant') || '-1';
    shownValues = JSON.stringify(formValues());

    $('.mtrn-color-picker').wpColorPicker({
      change: schedulePreview,
      clear: schedulePreview
    });

    $('input[type="range"][id^="mtrn_"]').on('input', function() {
      $('#' + this.id + '_value').text(this.value + '%');
    });

    $('#mtrn_group, #mtrn_participant').on('change', function() {
      chosen[this.id === 'mtrn_group' ? 'group' : 'participant'] = this.value;
    });

    $('#mtrn_tournament_id').on('input', function() {
      // The preview follows once the new ID is checked
      tournamentPending = true;
      clearTimeout(tournamentTimer);
      tournamentTimer = setTimeout(function() {
        loadTournament();
      }, TOURNAMENT_DELAY);
    });

    // A browser fires both events for one change; the second is a no-op
    $('input[id^="mtrn_"], select[id^="mtrn_"]').on('input change', schedulePreview);

    $('.mtrn-refresh-button').on('click', function() {
      if (tournamentId()) {
        loadTournament($(this));
      }
    });

    if (tournamentId()) {
      loadTournament();
    }
  });

})(jQuery, window.wp);
