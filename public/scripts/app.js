// Scripts for signed-in pages (layouts/app). Each feature is a module in ./modules; this file only
// starts them. Everything works without JavaScript too: links are real pages, forms post normally.
// Modules run after the page is parsed (type="module" is deferred), so the elements are there.

import { initToasts } from './modules/toast.js';
import { initValidation } from './modules/validation.js';
import { initFetchForms } from './modules/fetch-form.js';
import { initDialogs } from './modules/dialogs.js';
import { initConfirmations } from './modules/confirm.js';
import { initAutosubmitForms } from './modules/autosubmit.js';
import { initResponseCharts } from './modules/response-chart.js';
import { initLiveRefresh } from './modules/live-refresh.js';
import { initProtocolPlaceholders } from './modules/protocol-placeholder.js';
import { initServerStatus } from './modules/server-status.js';
import { initAlertsSwitch } from './modules/alerts-switch.js';
import { initAlertSettings } from './modules/alert-settings.js';

initToasts();
initValidation(); // before initFetchForms(): an invalid form is never sent
initFetchForms();

initDialogs();
initConfirmations();
initAutosubmitForms();
initResponseCharts();
initLiveRefresh();
initProtocolPlaceholders();
initServerStatus();
initAlertsSwitch();
initAlertSettings();
