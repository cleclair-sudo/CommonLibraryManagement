(function ($) {
    'use strict';

    $(function () {
        var $menuItems = $('#calsys-dashboard-menu-list');
        $menuItems.on('click', '[data-menu-move]', function () {
            var $item = $(this).closest('li');
            var direction = $(this).attr('data-menu-move');
            if (direction === 'up' && $item.prev().length) {
                $item.insertBefore($item.prev());
            } else if (direction === 'down' && $item.next().length) {
                $item.insertAfter($item.next());
            }
        });

        var $types = $('#calsys-staff-types');
        if (!$types.length) {
            return;
        }

        var nextIndex = $types.find('.calsys-type-row').length;
        var typeTemplate = wp.template('calsys-staff-type');
        var $categories = $('#calsys-event-categories');
        var nextCategoryIndex = $categories.find('.calsys-category-row').length;
        var categoryTemplate = wp.template('calsys-event-category');

        function initializeColorPicker($scope) {
            $scope.find('.calsys-color-picker').wpColorPicker();
        }

        initializeColorPicker($(document));

        var settings = document.querySelector('.calsys-admin-settings');
        if (settings) {
            settings.querySelectorAll('section.calsys-settings-card, #calsys-settings-rooms, #calsys-settings-equipment').forEach(function (section) {
                var heading = section.querySelector('h2');
                if (!heading) {
                    return;
                }
                var details = document.createElement('details');
                details.className = 'calsys-settings-accordion';
                var summary = document.createElement('summary');
                summary.appendChild(heading);
                var body = document.createElement('div');
                body.className = 'calsys-settings-body';
                while (section.firstChild) {
                    body.appendChild(section.firstChild);
                }
                details.appendChild(summary);
                details.appendChild(body);
                details.open = Array.prototype.some.call(
                    body.querySelectorAll('.notice, [role="alert"], [role="status"]'),
                    function (message) {
                        return message.textContent.trim() !== '';
                    }
                );
                section.appendChild(details);
            });

            function revealSetting(target) {
                if (!target || !settings.contains(target)) {
                    return;
                }
                var details = target.matches('.calsys-settings-accordion') ? target : target.querySelector('.calsys-settings-accordion');
                if (details) {
                    details.open = true;
                }
                // Open nested template panels too before the browser focuses an invalid field.
                for (var parent = target.parentElement; parent && parent !== settings; parent = parent.parentElement) {
                    if (parent.tagName === 'DETAILS') {
                        parent.open = true;
                    }
                }
            }

            function revealHash() {
                var target = document.getElementById(window.location.hash.slice(1));
                revealSetting(target);
                if (target && settings.contains(target)) {
                    target.scrollIntoView();
                }
            }

            settings.addEventListener('click', function (event) {
                var link = event.target.closest('a[href^="#"]');
                if (link) {
                    revealSetting(document.getElementById(link.getAttribute('href').slice(1)));
                }
            });
            settings.addEventListener('invalid', function (event) {
                revealSetting(event.target);
            }, true);
            window.addEventListener('hashchange', revealHash);
            revealHash();
        }

        $('#calsys-add-type').on('click', function () {
            if ($types.find('.calsys-type-row').length >= 50) {
                return;
            }
            $types.append(typeTemplate({ index: nextIndex }));
            nextIndex += 1;
            initializeColorPicker($types.find('.calsys-type-row').last());
        });

        $types.on('click', '.calsys-remove-type', function () {
            if (window.confirm(calsysSettings.confirmRemoveType)) {
                $(this).closest('.calsys-type-row').remove();
            }
        });

        $('#calsys-add-category').on('click', function () {
            if ($categories.find('.calsys-category-row').length >= 40) {
                return;
            }
            $categories.append(categoryTemplate({ index: nextCategoryIndex }));
            nextCategoryIndex += 1;
        });

        $categories.on('click', '.calsys-remove-category', function () {
            $(this).closest('.calsys-category-row').remove();
        });

        var $holidays = $('#calsys-holiday-hours');
        var $hoursTables = $('#calsys-weekly-hours, #calsys-holiday-hours');
        $hoursTables.on('input change', '[data-calsys-hours-input]', function () {
            if (this.value) {
                $(this).closest('tr').find('select').val('open');
            }
        });
        $hoursTables.on('change', 'select', function () {
            if (this.value !== 'open') {
                $(this).closest('tr').find('[data-calsys-hours-input]').val('');
            }
        });
        var nextHolidayIndex = $holidays.find('.calsys-holiday-row').length;
        $('#calsys-add-holiday').on('click', function () {
            if ($holidays.find('.calsys-holiday-row').length >= 100) {
                return;
            }
            var template = document.getElementById('calsys-holiday-template');
            $holidays.append(template.innerHTML.replace(/INDEX/g, String(nextHolidayIndex)));
            nextHolidayIndex += 1;
        });
        $holidays.on('click', '.calsys-remove-holiday', function () {
            $(this).closest('.calsys-holiday-row').remove();
        });
    });
})(jQuery);
