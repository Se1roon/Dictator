// Scripts for pages outside the app (layouts/auth): sign-in, registration, password reset.
// The forms work without JavaScript too; the server checks everything again.

import { initValidation } from './modules/validation.js';
import { initPasswordToggles } from './modules/password-toggle.js';

initValidation();
initPasswordToggles();
