import { initializeAccountList } from './account-list';

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => initializeAccountList());
else initializeAccountList();
