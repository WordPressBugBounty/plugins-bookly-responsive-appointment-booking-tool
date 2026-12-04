jQuery(function ($) {
    if (typeof BooklyCalendarPage === 'undefined' || typeof BooklyL10nCalendar === 'undefined') {
        return;
    }
    BooklyCalendarPage.showCalendar('bookly-calendar-page', $.extend({
        ajaxUrl: ajaxurl,
        csrfToken: BooklyL10nGlobal.csrf_token
    }, BooklyL10nCalendar));
});
