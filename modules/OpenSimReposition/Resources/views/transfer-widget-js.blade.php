<script>
(function () {
    'use strict';
    function initialize() {
        var $ = window.jQuery;
        if (!$ || !$.fn.select2) return;
        $('[data-jtr-select]').each(function () {
            var $select = $(this);
            if ($select.hasClass('select2-hidden-accessible')) return;
            $select.select2({
                width: '100%',
                placeholder: 'Search tail, aircraft type or airport',
                allowClear: true,
                minimumResultsForSearch: 0,
                dropdownParent: $select.closest('.jtr-widget')
            });
            var label = this.getAttribute('aria-labelledby');
            if (label) $select.next('.select2-container').find('.select2-selection').attr('aria-labelledby', label);
            $select.on('select2:open', function () {
                var input = $select.closest('.jtr-widget').find('.select2-search__field');
                input.attr('aria-label', 'Search aircraft by tail, type or airport');
                if (input.length) input[0].focus();
            });
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initialize, { once: true });
    else initialize();
}());

</script>
