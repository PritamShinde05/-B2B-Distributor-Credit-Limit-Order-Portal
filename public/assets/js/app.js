(function ($) {
  'use strict';

  const csrfToken = $('meta[name="csrf-token"]').attr('content') || '';

  $.ajaxSetup({
    headers: {
      'X-CSRF-TOKEN': csrfToken,
      'X-Requested-With': 'XMLHttpRequest'
    }
  });

  window.Portal = {
    csrfToken: csrfToken,

    formatMoney: function (amount) {
      const val = Number(amount || 0);
      const neg = val < 0;
      const abs = Math.abs(val).toFixed(2);
      const parts = abs.split('.');
      let intPart = parts[0];
      if (intPart.length > 3) {
        const lastThree = intPart.slice(-3);
        const rest = intPart.slice(0, -3).replace(/\B(?=(\d{2})+(?!\d))/g, ',');
        intPart = rest + ',' + lastThree;
      }
      return (neg ? '-' : '') + '₹' + intPart + '.' + parts[1];
    },

    escapeHtml: function (str) {
      return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
    },

    pollNotifications: function () {
      const $badge = $('#notifBadgeCount');
      const $list = $('#notifDropdownList');
      if (!$badge.length) {
        return;
      }

      $.getJSON('/notifications/unread')
        .done(function (res) {
          if (!res || !res.success || !res.data) {
            return;
          }
          const count = Number(res.data.count || 0);
          if (count > 0) {
            $badge.text(count > 99 ? '99+' : count).removeClass('d-none');
          } else {
            $badge.text('0').addClass('d-none');
          }

          const items = res.data.items || [];
          if (items.length === 0) {
            $list.html('<div class="px-3 py-3 text-muted small text-center">No unread alerts.</div>');
            return;
          }

          let html = '';
          items.forEach(function (n) {
            html += '<a href="' + Portal.escapeHtml(n.link) + '" class="dropdown-item py-2 border-bottom text-wrap small">' +
              '<div class="fw-medium text-dark">' + Portal.escapeHtml(n.message) + '</div>' +
              '<div class="text-muted" style="font-size:0.75rem;">' + Portal.escapeHtml(n.created_at) + '</div>' +
              '</a>';
          });
          $list.html(html);
        });
    }
  };

  $(document).ready(function () {
    if ($('#notifBadgeCount').length) {
      Portal.pollNotifications();
      setInterval(Portal.pollNotifications, 30000);
    }

    // Generic confirmation handler for forms with data-confirm
    $(document).on('submit', 'form[data-confirm]', function (e) {
      const msg = $(this).data('confirm');
      if (msg && !window.confirm(msg)) {
        e.preventDefault();
      }
    });
  });
})(jQuery);
