<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/modules.php';

$router = new Router();

$router->get('/', static function (): void {
    if (!app_installed()) {
        redirect('/setup');
    }

    if (Auth::check()) {
        redirect('/dashboard');
    }

    redirect('/login');
});

$router->get('/setup', static function (): void {
    handle_setup_page();
});
$router->post('/setup', static function (): void {
    handle_setup_submit();
});

$router->get('/login', static function (): void {
    handle_login_page();
});
$router->post('/login', static function (): void {
    handle_login_submit();
});
$router->get('/forgot-password', static function (): void {
    handle_forgot_password_page();
});
$router->post('/forgot-password', static function (): void {
    handle_forgot_password_submit();
});
$router->get('/reset-password/{token}', static function (array $params): void {
    handle_reset_password_page($params);
});
$router->post('/reset-password/{token}', static function (array $params): void {
    handle_reset_password_submit($params);
});
$router->post('/logout', static function (): void {
    handle_logout_submit();
});

// Mobile API v1. Stock mutations still pass through the existing inventory services.
$router->post('/api/v1/auth/login', static function (): void {
    handle_mobile_api_login();
});
$router->post('/api/v1/auth/refresh', static function (): void {
    handle_mobile_api_refresh();
});
$router->post('/api/v1/auth/logout', static function (): void {
    handle_mobile_api_logout();
});
$router->get('/api/v1/me', static function (): void {
    handle_mobile_api_me();
});
$router->post('/api/v1/me/verify-password', static function (): void {
    handle_mobile_api_verify_password();
});
$router->get('/api/v1/bootstrap', static function (): void {
    handle_mobile_api_bootstrap();
});
$router->get('/api/v1/sync', static function (): void {
    handle_mobile_api_sync();
});
$router->get('/api/v1/operations/mine', static function (): void {
    handle_mobile_api_operations_mine();
});
$router->get('/api/v1/storages', static function (): void {
    handle_mobile_api_storages();
});
$router->get('/api/v1/storages/{id}/items', static function (array $params): void {
    handle_mobile_api_storage_items($params);
});
$router->get('/api/v1/items/lookup', static function (): void {
    handle_mobile_api_item_lookup();
});
$router->get('/api/v1/items/{id}', static function (array $params): void {
    handle_mobile_api_item_show($params);
});
$router->post('/api/v1/movements/usage', static function (): void {
    handle_mobile_api_usage();
});
$router->post('/api/v1/movements/restock', static function (): void {
    handle_mobile_api_restock();
});
$router->post('/api/v1/movements/batch', static function (): void {
    handle_mobile_api_batch();
});
$router->get('/api/v1/handovers', static function (): void {
    handle_mobile_api_handovers();
});
$router->post('/api/v1/handovers', static function (): void {
    handle_mobile_api_handover_create();
});
$router->get('/api/v1/handovers/mine', static function (): void {
    handle_mobile_api_handovers_mine();
});
$router->get('/api/v1/handovers/{id}', static function (array $params): void {
    handle_mobile_api_handover_show($params);
});
$router->post('/api/v1/handovers/{id}/receipt', static function (array $params): void {
    handle_mobile_api_handover_receive($params);
});
$router->post('/api/v1/handovers/{id}/confirm-receipt', static function (array $params): void {
    handle_mobile_api_handover_confirm_receipt($params);
});
$router->post('/api/v1/handovers/{id}/closeout', static function (array $params): void {
    handle_mobile_api_handover_closeout($params);
});
$router->post('/api/v1/handovers/{id}/approve-closeout', static function (array $params): void {
    handle_mobile_api_handover_approve_closeout($params);
});
$router->post('/api/v1/handovers/{id}/approve-request', static function (array $params): void {
    handle_mobile_api_handover_approve_request($params);
});
$router->post('/api/v1/handovers/{id}/reject-request', static function (array $params): void {
    handle_mobile_api_handover_reject_request($params);
});
$router->post('/api/v1/handovers/{id}/cancel', static function (array $params): void {
    handle_mobile_api_handover_cancel($params);
});
$router->post('/api/v1/handovers/{id}/custody-returns', static function (array $params): void {
    handle_mobile_api_handover_custody_return_create($params);
});
$router->get('/api/v1/handovers/{id}/custody-returns/{return_id}', static function (array $params): void {
    handle_mobile_api_handover_custody_return_show($params);
});
$router->post('/api/v1/handovers/{id}/custody-returns/{return_id}/approve', static function (array $params): void {
    handle_mobile_api_handover_custody_return_approve($params);
});
$router->post('/api/v1/handovers/{id}/custody-returns/{return_id}/reject', static function (array $params): void {
    handle_mobile_api_handover_custody_return_reject($params);
});
$router->post('/api/v1/integrations/kona/wristband-checkins', static function (): void {
    handle_wristband_checkin_api();
});

$router->get('/dashboard', static function (): void {
    handle_dashboard_page();
});
$router->get('/notifications', static function (): void {
    handle_notifications_index();
});
$router->get('/notifications/feed', static function (): void {
    handle_notifications_feed();
});
$router->get('/live-sync', static function (): void {
    handle_web_inventory_sync();
});
$router->post('/notifications/read-all', static function (): void {
    handle_notifications_read_all_submit();
});
$router->get('/global-search', static function (): void {
    handle_global_search();
});
$router->get('/open/{reference}', static function (array $params): void {
    handle_workflow_reference_open($params);
});

$router->get('/storages', static function (): void {
    handle_storages_index();
});
$router->get('/storages/create', static function (): void {
    handle_storages_create_page();
});
$router->post('/storages/create', static function (): void {
    handle_storages_create_submit();
});
$router->get('/storages/{id}', static function (array $params): void {
    handle_storages_show($params);
});
$router->get('/storages/{id}/edit', static function (array $params): void {
    handle_storages_edit_page($params);
});
$router->post('/storages/{id}/edit', static function (array $params): void {
    handle_storages_edit_submit($params);
});
$router->post('/storages/{id}/status', static function (array $params): void {
    handle_storages_status_submit($params);
});

$router->get('/items', static function (): void {
    handle_items_index();
});
$router->get('/items/create', static function (): void {
    handle_items_create_page();
});
$router->post('/items/create', static function (): void {
    handle_items_create_submit();
});
$router->get('/items/{id}', static function (array $params): void {
    handle_items_show($params);
});
$router->get('/items/{id}/edit', static function (array $params): void {
    handle_items_edit_page($params);
});
$router->post('/items/{id}/edit', static function (array $params): void {
    handle_items_edit_submit($params);
});
$router->post('/items/{id}/status', static function (array $params): void {
    handle_items_status_submit($params);
});
$router->post('/items/{id}/package-presets', static function (array $params): void {
    handle_item_package_preset_save_submit($params);
});
$router->post('/items/{id}/package-presets/{preset_id}/delete', static function (array $params): void {
    handle_item_package_preset_delete_submit($params);
});
$router->post('/items/{id}/locations/{storage_id}/remove', static function (array $params): void {
    handle_item_location_remove_submit($params);
});
$router->post('/items/{id}/movements', static function (array $params): void {
    handle_item_movement_submit($params);
});

$router->get('/company-assets', static function (): void {
    handle_assets_index();
});
$router->get('/company-assets/create', static function (): void {
    handle_assets_create_page();
});
$router->post('/company-assets/create', static function (): void {
    handle_assets_create_submit();
});
$router->get('/company-assets/categories', static function (): void {
    handle_asset_categories_index();
});
$router->post('/company-assets/categories/create', static function (): void {
    handle_asset_categories_create_submit();
});
$router->post('/company-assets/categories/reorder', static function (): void {
    handle_asset_categories_reorder_submit();
});
$router->post('/company-assets/categories/{id}/edit', static function (array $params): void {
    handle_asset_categories_edit_submit($params);
});
$router->post('/company-assets/categories/{id}/status', static function (array $params): void {
    handle_asset_categories_status_submit($params);
});
$router->get('/company-assets/{id}', static function (array $params): void {
    handle_assets_show($params);
});
$router->get('/company-assets/{id}/signoff.pdf', static function (array $params): void {
    handle_asset_signoff_pdf_download($params);
});
$router->get('/company-assets/{id}/signoff.xlsx', static function (array $params): void {
    handle_asset_signoff_excel_download($params);
});
$router->get('/company-assets/{id}/edit', static function (array $params): void {
    handle_assets_edit_page($params);
});
$router->post('/company-assets/{id}/edit', static function (array $params): void {
    handle_assets_edit_submit($params);
});
$router->post('/company-assets/{id}/status', static function (array $params): void {
    handle_assets_status_submit($params);
});
$router->post('/company-assets/{id}/assign', static function (array $params): void {
    handle_assets_assign_submit($params);
});
$router->post('/company-assets/{id}/confirm-receipt', static function (array $params): void {
    handle_assets_confirm_receipt_submit($params);
});
$router->post('/company-assets/{id}/request-return', static function (array $params): void {
    handle_assets_request_return_submit($params);
});
$router->post('/company-assets/{id}/confirm-return', static function (array $params): void {
    handle_assets_confirm_return_submit($params);
});
$router->post('/company-assets/{id}/maintenance', static function (array $params): void {
    handle_assets_maintenance_submit($params);
});
$router->post('/company-assets/{id}/maintenance/{maintenance_id}/complete', static function (array $params): void {
    handle_assets_maintenance_complete_submit($params);
});
$router->post('/company-assets/{id}/override-status', static function (array $params): void {
    handle_assets_status_override_submit($params);
});
$router->post('/company-assets/{id}/documents', static function (array $params): void {
    handle_assets_documents_submit($params);
});
$router->get('/assets/create', static function (): void {
    redirect('/company-assets/create');
});
$router->post('/assets/create', static function (): void {
    handle_assets_create_submit();
});
$router->get('/assets/categories', static function (): void {
    handle_asset_categories_index();
});
$router->post('/assets/categories/create', static function (): void {
    handle_asset_categories_create_submit();
});
$router->post('/assets/categories/reorder', static function (): void {
    handle_asset_categories_reorder_submit();
});
$router->post('/assets/categories/{id}/edit', static function (array $params): void {
    handle_asset_categories_edit_submit($params);
});
$router->post('/assets/categories/{id}/status', static function (array $params): void {
    handle_asset_categories_status_submit($params);
});
$router->get('/assets/{id}', static function (array $params): void {
    redirect('/company-assets/' . (int) $params['id']);
});
$router->get('/assets/{id}/signoff.pdf', static function (array $params): void {
    handle_asset_signoff_pdf_download($params);
});
$router->get('/assets/{id}/signoff.xlsx', static function (array $params): void {
    handle_asset_signoff_excel_download($params);
});
$router->get('/assets/{id}/edit', static function (array $params): void {
    redirect('/company-assets/' . (int) $params['id'] . '/edit');
});
$router->post('/assets/{id}/edit', static function (array $params): void {
    handle_assets_edit_submit($params);
});
$router->post('/assets/{id}/status', static function (array $params): void {
    handle_assets_status_submit($params);
});
$router->post('/assets/{id}/assign', static function (array $params): void {
    handle_assets_assign_submit($params);
});
$router->post('/assets/{id}/confirm-receipt', static function (array $params): void {
    handle_assets_confirm_receipt_submit($params);
});
$router->post('/assets/{id}/request-return', static function (array $params): void {
    handle_assets_request_return_submit($params);
});
$router->post('/assets/{id}/confirm-return', static function (array $params): void {
    handle_assets_confirm_return_submit($params);
});
$router->post('/assets/{id}/maintenance', static function (array $params): void {
    handle_assets_maintenance_submit($params);
});
$router->post('/assets/{id}/maintenance/{maintenance_id}/complete', static function (array $params): void {
    handle_assets_maintenance_complete_submit($params);
});
$router->post('/assets/{id}/override-status', static function (array $params): void {
    handle_assets_status_override_submit($params);
});
$router->post('/assets/{id}/documents', static function (array $params): void {
    handle_assets_documents_submit($params);
});

$router->get('/movements', static function (): void {
    handle_movements_index();
});
$router->get('/scan', static function (): void {
    handle_scan_index();
});
$router->get('/scan/manual', static function (): void {
    handle_scan_manual_page();
});
$router->get('/scan/lookup', static function (): void {
    handle_scan_lookup();
});
$router->post('/scan/manual-restock', static function (): void {
    handle_scan_manual_restock_submit();
});
$router->post('/scan/manual-restock/batch', static function (): void {
    handle_scan_manual_restock_batch_submit();
});
$router->post('/scan/movements/batch', static function (): void {
    handle_scan_movement_batch_submit();
});
$router->get('/requests', static function (): void {
    handle_requests_index();
});
$router->get('/wristbands', static function (): void {
    handle_wristband_codes_page();
});
$router->get('/wristbands/imports', static function (): void {
    handle_wristband_imports_page();
});
$router->get('/wristbands/imports/items', static function (): void {
    handle_wristband_import_items();
});
$router->post('/wristbands/imports/preflight', static function (): void {
    handle_wristband_import_preflight_submit();
});
$router->get('/wristbands/imports/sample.csv', static function (): void {
    handle_wristband_import_sample_csv();
});
$router->get('/wristbands/imports/sample.xlsx', static function (): void {
    handle_wristband_import_sample_xlsx();
});
$router->post('/wristbands/imports', static function (): void {
    handle_wristband_import_submit();
});
$router->get('/wristbands/sessions', static function (): void {
    handle_wristband_sessions_page();
});
$router->get('/wristbands/exceptions', static function (): void {
    handle_wristband_exceptions_page();
});
$router->get('/wristbands/integrations', static function (): void {
    handle_wristband_integrations_page();
});
$router->post('/wristbands/codes/{id}/state', static function (array $params): void {
    handle_wristband_code_state_submit($params);
});
$router->post('/wristbands/integrations/global', static function (): void {
    handle_wristband_global_toggle_submit();
});
$router->post('/wristbands/integrations/storage/{storage_id}', static function (array $params): void {
    handle_wristband_integration_submit($params);
});
$router->post('/wristbands/integrations/{id}/rotate', static function (array $params): void {
    handle_wristband_rotate_key_submit($params);
});
$router->post('/wristbands/sessions/{id}/pause', static function (array $params): void {
    handle_wristband_session_pause_submit($params);
});
$router->post('/wristbands/sessions/{id}/resume', static function (array $params): void {
    handle_wristband_session_resume_submit($params);
});
$router->post('/wristbands/sessions/{id}/manual', static function (array $params): void {
    handle_wristband_session_manual_submit($params);
});
$router->post('/wristbands/events/{id}/accept', static function (array $params): void {
    handle_wristband_event_accept_submit($params);
});
$router->post('/wristbands/events/{id}/discard', static function (array $params): void {
    handle_wristband_event_discard_submit($params);
});
$router->post('/wristbands/events/{id}/reverse', static function (array $params): void {
    handle_wristband_event_reverse_submit($params);
});
$router->get('/requests/create', static function (): void {
    handle_requests_create_page();
});
$router->post('/requests/create', static function (): void {
    handle_requests_create_submit();
});
$router->get('/requests/{id}', static function (array $params): void {
    handle_requests_show($params);
});
$router->post('/requests/{id}/submit', static function (array $params): void {
    handle_requests_submit_submit($params);
});
$router->post('/requests/{id}/approve', static function (array $params): void {
    handle_requests_approve_submit($params);
});
$router->post('/requests/{id}/reject', static function (array $params): void {
    handle_requests_reject_submit($params);
});
$router->post('/requests/{id}/receive', static function (array $params): void {
    handle_requests_receive_submit($params);
});
$router->post('/requests/{id}/confirm-receipt', static function (array $params): void {
    handle_requests_confirm_receipt_submit($params);
});
$router->post('/requests/{id}/cancel', static function (array $params): void {
    handle_requests_cancel_submit($params);
});
$router->post('/requests/{id}/recover', static function (array $params): void {
    handle_requests_recover_submit($params);
});
$router->post('/requests/{id}/void', static function (array $params): void {
    handle_requests_void_submit($params);
});
$router->get('/handovers', static function (): void {
    handle_handovers_index();
});
$router->get('/handovers/create', static function (): void {
    handle_handovers_create_page();
});
$router->post('/handovers/create', static function (): void {
    handle_handovers_create_submit();
});
$router->get('/handovers/custody', static function (): void {
    handle_handover_custody_index();
});
$router->get('/handovers/custody/export', static function (): void {
    handle_export_handover_custody();
});
$router->get('/handovers/custody/quarantine', static function (): void {
    handle_handover_custody_quarantine();
});
$router->post('/handovers/custody/quarantine/{line_id}/return-to-service', static function (array $params): void {
    handle_handover_custody_quarantine_return_to_service($params);
});
$router->post('/handovers/custody/quarantine/{line_id}/dispose', static function (array $params): void {
    handle_handover_custody_quarantine_dispose($params);
});
$router->post('/handovers/{id}/custody-returns', static function (array $params): void {
    handle_handover_custody_return_create($params);
});
$router->get('/handovers/{id}/custody-returns/{return_id}', static function (array $params): void {
    handle_handover_custody_return_show($params);
});
$router->post('/handovers/{id}/custody-returns/{return_id}/submit', static function (array $params): void {
    handle_handover_custody_return_submit($params);
});
$router->post('/handovers/{id}/custody-returns/{return_id}/approve', static function (array $params): void {
    handle_handover_custody_return_approve($params);
});
$router->post('/handovers/{id}/custody-returns/{return_id}/reject', static function (array $params): void {
    handle_handover_custody_return_reject($params);
});
$router->post('/handovers/{id}/custody-returns/{return_id}/replacement', static function (array $params): void {
    handle_handover_custody_replacement_create($params);
});
$router->get('/handovers/{id}', static function (array $params): void {
    handle_handovers_show($params);
});
$router->post('/handovers/{id}/lines', static function (array $params): void {
    handle_handovers_lines_submit($params);
});
$router->post('/handovers/{id}/approve-request', static function (array $params): void {
    handle_handovers_approve_request_submit($params);
});
$router->post('/handovers/{id}/reject-request', static function (array $params): void {
    handle_handovers_reject_request_submit($params);
});
$router->post('/handovers/{id}/cancel', static function (array $params): void {
    handle_handovers_cancel_submit($params);
});
$router->post('/handovers/{id}/recover', static function (array $params): void {
    handle_handovers_recover_submit($params);
});
$router->post('/handovers/{id}/status-override', static function (array $params): void {
    handle_handovers_status_override_submit($params);
});
$router->post('/handovers/{id}/void', static function (array $params): void {
    handle_handovers_void_submit($params);
});
$router->post('/handovers/{id}/receive', static function (array $params): void {
    handle_handovers_receive_submit($params);
});
$router->post('/handovers/{id}/confirm-receipt', static function (array $params): void {
    handle_handovers_confirm_receipt_submit($params);
});
$router->post('/handovers/{id}/close', static function (array $params): void {
    handle_handovers_close_submit($params);
});
$router->post('/handovers/{id}/approve', static function (array $params): void {
    handle_handovers_approve_submit($params);
});
$router->post('/handovers/{id}/wristband-session/start', static function (array $params): void {
    handle_wristband_session_start_submit($params);
});
$router->get('/stocktakes', static function (): void {
    handle_stocktakes_index();
});
$router->get('/stocktakes/create', static function (): void {
    handle_stocktakes_create_page();
});
$router->post('/stocktakes/create', static function (): void {
    handle_stocktakes_create_submit();
});
$router->get('/stocktakes/{id}', static function (array $params): void {
    handle_stocktakes_show($params);
});
$router->post('/stocktakes/{id}/count', static function (array $params): void {
    handle_stocktakes_count_submit($params);
});
$router->post('/stocktakes/{id}/approve', static function (array $params): void {
    handle_stocktakes_approve_submit($params);
});
$router->post('/stocktakes/{id}/cancel', static function (array $params): void {
    handle_stocktakes_cancel_submit($params);
});
$router->get('/purchases', static function (): void {
    handle_purchases_index();
});
$router->get('/purchases/create', static function (): void {
    handle_purchases_create_page();
});
$router->post('/purchases/create', static function (): void {
    handle_purchases_create_submit();
});
$router->get('/purchases/import', static function (): void {
    handle_purchases_import_page();
});
$router->post('/purchases/import/drafts', static function (): void {
    handle_purchases_import_drafts_submit();
});
$router->post('/purchases/ocr-preview', static function (): void {
    handle_purchase_ocr_preview_submit();
});
$router->get('/purchases/{id}', static function (array $params): void {
    handle_purchases_show($params);
});
$router->get('/purchases/{id}/edit', static function (array $params): void {
    handle_purchases_edit_page($params);
});
$router->post('/purchases/{id}/edit', static function (array $params): void {
    handle_purchases_edit_submit($params);
});
$router->post('/purchases/{id}/submit', static function (array $params): void {
    handle_purchases_submit_submit($params);
});
$router->post('/purchases/{id}/approve', static function (array $params): void {
    handle_purchases_approve_submit($params);
});
$router->post('/purchases/{id}/reject', static function (array $params): void {
    handle_purchases_reject_submit($params);
});
$router->post('/purchases/{id}/receive', static function (array $params): void {
    handle_purchases_receive_submit($params);
});
$router->post('/purchases/{id}/confirm-receipt', static function (array $params): void {
    handle_purchases_confirm_receipt_submit($params);
});
$router->post('/purchases/{id}/cancel', static function (array $params): void {
    handle_purchases_cancel_submit($params);
});
$router->get('/purchases/documents/{id}/download', static function (array $params): void {
    handle_purchase_document_download($params);
});
$router->post('/purchases/documents/{id}/delete', static function (array $params): void {
    handle_purchase_document_delete_submit($params);
});
$router->get('/files', static function (): void {
    handle_files_index();
});
$router->get('/files/{id}/download', static function (array $params): void {
    handle_file_download($params);
});
$router->get('/workflow-documents/{id}/view', static function (array $params): void {
    handle_workflow_document_view($params);
});
$router->get('/workflow-documents/{id}/download', static function (array $params): void {
    handle_workflow_document_download($params);
});
$router->get('/documentation', static function (): void {
    handle_documentation_index();
});
$router->get('/suppliers', static function (): void {
    handle_suppliers_index();
});
$router->get('/suppliers/create', static function (): void {
    handle_suppliers_create_page();
});
$router->post('/suppliers/create', static function (): void {
    handle_suppliers_create_submit();
});
$router->get('/suppliers/{id}', static function (array $params): void {
    handle_suppliers_show($params);
});
$router->get('/suppliers/{id}/edit', static function (array $params): void {
    handle_suppliers_edit_page($params);
});
$router->post('/suppliers/{id}/edit', static function (array $params): void {
    handle_suppliers_edit_submit($params);
});
$router->post('/suppliers/{id}/status', static function (array $params): void {
    handle_suppliers_status_submit($params);
});
$router->get('/reorder', static function (): void {
    handle_reorder_index();
});
$router->post('/reorder/create-purchase', static function (): void {
    handle_reorder_create_purchase_submit();
});
$router->get('/labels', static function (): void {
    handle_labels_index();
});
$router->get('/audit-log', static function (): void {
    handle_audit_index();
});
$router->get('/email-logs', static function (): void {
    handle_email_logs_index();
});
$router->get('/reports', static function (): void {
    handle_reports_index();
});
$router->get('/reports/presets', static function (): void {
    handle_report_presets_index();
});
$router->post('/reports/presets', static function (): void {
    handle_report_preset_save_submit();
});
$router->post('/reports/presets/{id}/edit', static function (array $params): void {
    handle_report_preset_save_submit($params);
});
$router->post('/reports/presets/{id}/duplicate', static function (array $params): void {
    handle_report_preset_duplicate_submit($params);
});
$router->post('/reports/presets/{id}/archive', static function (array $params): void {
    handle_report_preset_archive_submit($params);
});
$router->get('/exports/items', static function (): void {
    handle_export_items();
});
$router->get('/exports/items.xlsx', static function (): void {
    handle_export_items_xlsx();
});
$router->get('/exports/assets', static function (): void {
    handle_export_assets();
});
$router->get('/exports/assets.xlsx', static function (): void {
    handle_export_assets_xlsx();
});
$router->get('/exports/movements', static function (): void {
    handle_export_movements();
});
$router->get('/exports/movements.xlsx', static function (): void {
    handle_export_movements_xlsx();
});
$router->get('/exports/daily-summary', static function (): void {
    handle_export_daily_summary();
});
$router->get('/exports/daily-summary.xlsx', static function (): void {
    handle_export_daily_summary_xlsx();
});
$router->get('/exports/storages', static function (): void {
    handle_export_storages();
});
$router->get('/exports/storages.xlsx', static function (): void {
    handle_export_storages_xlsx();
});
$router->get('/exports/requests', static function (): void {
    handle_export_requests();
});
$router->get('/exports/handovers', static function (): void {
    handle_export_handovers();
});
$router->get('/exports/purchases', static function (): void {
    handle_export_purchases();
});
$router->get('/exports/files', static function (): void {
    handle_export_files();
});
$router->get('/exports/stocktakes', static function (): void {
    handle_export_stocktakes();
});
$router->get('/exports/suppliers', static function (): void {
    handle_export_suppliers();
});
$router->get('/exports/reorder', static function (): void {
    handle_export_reorder();
});
$router->get('/exports/audit', static function (): void {
    handle_export_audit();
});
$router->get('/exports/email-logs', static function (): void {
    handle_export_email_logs();
});
$router->get('/exports/users', static function (): void {
    handle_export_users();
});

$router->get('/users', static function (): void {
    handle_users_index();
});
$router->get('/users/positions', static function (): void {
    handle_position_templates_index();
});
$router->get('/users/positions/create', static function (): void {
    handle_position_template_create_page();
});
$router->get('/users/positions/{id}/edit', static function (array $params): void {
    handle_position_template_edit_page($params);
});
$router->post('/users/positions/save', static function (): void {
    handle_position_template_save_submit();
});
$router->post('/users/positions/{id}/archive', static function (array $params): void {
    handle_position_template_archive_submit($params);
});
$router->post('/users/positions/{id}/recover', static function (array $params): void {
    handle_position_template_recover_submit($params);
});
$router->get('/users/hierarchy', static function (): void {
    handle_team_hierarchy_page();
});
$router->post('/users/hierarchy/move', static function (): void {
    handle_team_hierarchy_move_submit();
});
$router->get('/users/create', static function (): void {
    handle_users_create_page();
});
$router->post('/users/create', static function (): void {
    handle_users_create_submit();
});
$router->get('/users/{id}/edit', static function (array $params): void {
    handle_users_edit_page($params);
});
$router->post('/users/{id}/edit', static function (array $params): void {
    handle_users_edit_submit($params);
});
$router->post('/users/{id}/send-reset', static function (array $params): void {
    handle_users_send_reset_submit($params);
});
$router->post('/users/{id}/revoke-sessions', static function (array $params): void {
    handle_users_revoke_persistent_sessions_submit($params);
});
$router->post('/users/{id}/status', static function (array $params): void {
    handle_users_status_submit($params);
});

$router->get('/departments', static function (): void {
    handle_departments_page();
});
$router->post('/departments/save', static function (): void {
    handle_department_save_submit();
});
$router->post('/departments/{id}/archive', static function (array $params): void {
    handle_department_archive_submit($params);
});
$router->post('/departments/{id}/recover', static function (array $params): void {
    handle_department_recover_submit($params);
});

$router->get('/settings/site', static function (): void {
    handle_site_settings_page();
});
$router->post('/settings/logo', static function (): void {
    handle_site_logo_submit();
});
$router->post('/settings/site', static function (): void {
    handle_site_settings_submit();
});
$router->post('/settings/email-test', static function (): void {
    handle_site_email_test_submit();
});

$router->get('/mobile-access', static function (): void {
    handle_mobile_admin_page();
});
$router->post('/mobile-access/settings', static function (): void {
    handle_mobile_admin_settings_submit();
});
$router->post('/mobile-access/users/{id}', static function (array $params): void {
    handle_mobile_admin_user_submit($params);
});
$router->post('/mobile-access/devices/{id}/revoke', static function (array $params): void {
    handle_mobile_admin_device_revoke($params);
});

$router->get('/forms', static function (): void {
    handle_operation_forms_index();
});
$router->get('/forms/create', static function (): void {
    handle_operation_forms_create_page();
});
$router->post('/forms/create', static function (): void {
    handle_operation_forms_create();
});
$router->get('/forms/{id}', static function (array $params): void {
    handle_operation_forms_show($params);
});
$router->get('/forms/{id}/download', static function (array $params): void {
    handle_operation_forms_download($params);
});
$router->post('/forms/{id}/signed', static function (array $params): void {
    handle_operation_forms_signed_upload($params);
});
$router->get('/forms/{id}/documents/{document_id}', static function (array $params): void {
    handle_operation_forms_document($params);
});

$router->get('/forms/{id}/pdf', static function (array $params): void {
    handle_operation_forms_pdf($params);
});
$router->post('/forms/{id}/reschedule', static function (array $params): void {
    handle_operation_forms_reschedule($params);
});
$router->post('/forms/{id}/documents/{document_id}/confirm', static function (array $params): void {
    handle_operation_forms_confirm_signed($params);
});

$router->post('/handovers/{id}/reschedule', static function (array $params): void {
    handle_handovers_reschedule_submit($params);
});
$router->post('/handovers/{id}/top-up', static function (array $params): void {
    handle_handovers_top_up_submit($params);
});

$router->dispatch(request_method(), request_path());
