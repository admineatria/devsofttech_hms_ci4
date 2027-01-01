<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
        <h3 class="card-title mb-0">Hospital Profile</h3>
        <span class="badge bg-primary">Used across HMS reports and headers</span>
    </div>
    <div class="card-body">
        <?= csrf_field() ?>

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Hospital Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="hospital_name" value="<?= esc($hospital_name ?? '') ?>" placeholder="Enter hospital name">
            </div>
            <div class="col-md-6">
                <label class="form-label">Hospital Name (Local Language / Hindi)</label>
                <input type="text" class="form-control" id="hospital_name_hindi" value="<?= esc($hospital_name_hindi ?? '') ?>" placeholder="e.g. अस्पताल का नाम (Used in {{H_Name_Hindi}})">
            </div>
            <div class="col-md-6">
                <label class="form-label">Phone No</label>
                <input type="text" class="form-control" id="hospital_phone" value="<?= esc($hospital_phone ?? '') ?>" placeholder="Enter hospital phone">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">HMS Local Language (Prescriptions, Advice & Discharge)</label>
                <select class="form-select" id="hms_local_language">
                    <?php
                    $langOptions = is_array($supported_local_languages ?? null) && !empty($supported_local_languages)
                        ? $supported_local_languages
                        : [
                            'hi' => 'Hindi (हिन्दी)',
                            'mr' => 'Marathi (मराठी)',
                            'gu' => 'Gujarati (गुजराती / ગુજરાતી)',
                            'pa' => 'Punjabi (पंजाबी / ਪੰਜਾਬੀ)',
                            'bn' => 'Bengali (बंगाली / বাংলা)',
                            'ta' => 'Tamil (तमिल / தமிழ்)',
                            'te' => 'Telugu (तेलुगू / తెలుగు)',
                            'kn' => 'Kannada (कन्नड़ / ಕನ್ನಡ)',
                            'ml' => 'Malayalam (मलयालम / മലയാളം)',
                            'or' => 'Odia (ओड़िया / ଓଡ଼ିଆ)',
                            'as' => 'Assamese (असमिया / অসমীয়া)',
                            'ur' => 'Urdu (उर्दू / اردو)',
                            'en' => 'English Only (Do Not Print Local Language)',
                        ];
                    $selectedLang = strtolower(trim((string) ($hms_local_language ?? 'hi')));
                    foreach ($langOptions as $code => $label):
                    ?>
                        <option value="<?= esc((string) $code) ?>" <?= $selectedLang === (string) $code ? 'selected' : '' ?>><?= esc((string) $label) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text">Defines the local language used across OPD Prescriptions, IPD Discharge Summaries, and Advice Master.</div>
            </div>
            <div class="col-12">
                <label class="form-label">Address <span class="text-danger">*</span></label>
                <textarea class="form-control" id="hospital_address_1" rows="2" placeholder="Enter hospital address"><?= esc($hospital_address_1 ?? '') ?></textarea>
            </div>
            <div class="col-12">
                <label class="form-label">Address Line 2</label>
                <input type="text" class="form-control" id="hospital_address_2" value="<?= esc($hospital_address_2 ?? '') ?>" placeholder="City, State, PIN">
            </div>
            <div class="col-md-6">
                <label class="form-label">Hospital Email</label>
                <input type="text" class="form-control" id="hospital_email" value="<?= esc($hospital_email ?? '') ?>" placeholder="hospital@example.com">
            </div>
            <div class="col-md-6">
                <label class="form-label">Hospital HFR ID</label>
                <input type="text" class="form-control" id="hospital_hfr_id" value="<?= esc($hospital_hfr_id ?? '') ?>" placeholder="ABDM HFR ID">
            </div>
            <div class="col-md-6">
                <label class="form-label">Version / Update ID</label>
                <input type="text" class="form-control" id="footer_version" value="<?= esc($footer_version ?? '') ?>" placeholder="e.g. 2026.03.27.01">
                <div class="form-text">Shown in the footer so live deployments can be verified without code changes.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label">Sidebar Auto Hide (seconds)</label>
                <input type="number" class="form-control" id="sidebar_auto_hide_seconds" min="0" max="60" step="1" value="<?= esc($sidebar_auto_hide_seconds ?? '7') ?>" placeholder="7">
                <div class="form-text">Desktop only. Set 0 to disable auto-hide.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label">NABH Idle Auto Log-off (minutes) <span class="badge bg-info-subtle text-info">IMS.4a</span></label>
                <input type="number" class="form-control" id="idle_logoff_minutes" min="0" max="240" step="1" value="<?= esc($idle_logoff_minutes ?? '20') ?>" placeholder="20">
                <div class="form-text">Automatically logs out inactive users with a 60-second warning. Set 0 to disable.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label d-block">NHCX / PMJAY Integration <span class="badge bg-secondary-subtle text-secondary">Sandbox / Live Toggle</span></label>
                <div class="form-check form-switch mt-2">
                    <input class="form-check-input" type="checkbox" id="nhcx_enabled" <?= ($nhcx_enabled ?? '0') === '1' ? 'checked' : '' ?>>
                    <label class="form-check-label" for="nhcx_enabled">Enable NHCX Workspace &amp; Live Claim Status</label>
                </div>
                <div class="form-text">Default: <strong>Disabled</strong>. Keeps ABDM M1/M2/M3 active while hiding NHCX Workspace and Live Claim Status links until NHCX goes live. Refresh browser after saving.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label d-block">Image Edit Permission</label>
                <div class="form-check form-switch mt-2">
                    <input class="form-check-input" type="checkbox" id="allow_image_preupload_edit" <?= ($allow_image_preupload_edit ?? '0') === '1' ? 'checked' : '' ?>>
                    <label class="form-check-label" for="allow_image_preupload_edit">Allow rotate/crop before image upload</label>
                </div>
                <div class="form-text">Global master switch. User must also be granted permission <strong>media.image.preupload-edit</strong> from User Management → Give Permissions.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label d-block">Print Local Language on Prescriptions &amp; Discharge</label>
                <div class="form-check form-switch mt-2">
                    <input class="form-check-input" type="checkbox" id="hms_print_local_language" <?= ($hms_print_local_language ?? '1') !== '0' ? 'checked' : '' ?>>
                    <label class="form-check-label" for="hms_print_local_language">Show local language medicine directions &amp; advice below English</label>
                </div>
                <div class="form-text">Applies to OPD Prescription PDFs, Custom Templates, and IPD Discharge Summaries.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label d-block">OPD Consult v2 (AI Workspace) <span class="badge bg-primary-subtle text-primary">Feature Toggle</span></label>
                <div class="form-check form-switch mt-2">
                    <input class="form-check-input" type="checkbox" id="opd_consult_v2_enabled" <?= ($opd_consult_v2_enabled ?? '0') === '1' ? 'checked' : '' ?>>
                    <label class="form-check-label" for="opd_consult_v2_enabled">Show compact Consult v2 icon button in OPD Doctor Queue</label>
                </div>
                <div class="form-text">Default: <strong>Disabled</strong>. Enable per hospital when doctors want to use the new full-screen OPD Consult v2 workspace.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label d-block">AI Consult (Beta / Ambient Scribe) <span class="badge bg-warning-subtle text-dark">Beta Toggle</span></label>
                <div class="form-check form-switch mt-2">
                    <input class="form-check-input" type="checkbox" id="opd_ai_consult_beta_enabled" <?= ($opd_ai_consult_beta_enabled ?? '0') === '1' ? 'checked' : '' ?>>
                    <label class="form-check-label" for="opd_ai_consult_beta_enabled">Show AI Consult (Beta) button in OPD Doctor Queue</label>
                </div>
                <div class="form-text">Default: <strong>Disabled</strong>. Keep off for live hospitals until ready for shadow-trial testing.</div>
            </div>

            <div class="col-md-7">
                <label class="form-label">Hospital Logo</label>
                <input type="file" class="form-control" id="hospital_logo" accept=".png,.jpg,.jpeg,.webp">
                <div class="form-text">Accepted: PNG, JPG, JPEG, WEBP</div>
            </div>
            <div class="col-md-5">
                <label class="form-label">Current Logo</label>
                <div id="hospital_logo_preview" class="border rounded p-2 text-center bg-light">
                    <?php if (!empty($hospital_logo_url ?? '')): ?>
                        <img src="<?= esc((string) $hospital_logo_url) ?>" alt="Hospital Logo" style="max-height:80px;max-width:100%;">
                        <div class="small text-muted mt-1"><?= esc((string) ($hospital_logo ?? '')) ?></div>
                    <?php else: ?>
                        <span class="text-muted small">No logo uploaded</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-md-7">
                <label class="form-label fw-semibold">Login Screen Wallpaper / Branding Image</label>
                <input type="file" class="form-control" id="hospital_wallpaper" accept=".png,.jpg,.jpeg,.webp">
                <div class="form-text">Displayed on the software login page. Recommended: 1920x1080 or 1280x720 (PNG, JPG, WEBP).</div>
            </div>
            <div class="col-md-5">
                <label class="form-label fw-semibold">Current Wallpaper</label>
                <div id="hospital_wallpaper_preview" class="border rounded p-2 text-center bg-light">
                    <?php if (!empty($hospital_wallpaper_url ?? '')): ?>
                        <img src="<?= esc((string) $hospital_wallpaper_url) ?>" alt="Hospital Wallpaper" style="max-height:80px;max-width:100%;object-fit:cover;border-radius:4px;">
                        <div class="small text-muted mt-1"><?= esc((string) ($hospital_wallpaper ?? '')) ?></div>
                    <?php else: ?>
                        <span class="text-muted small">No wallpaper uploaded (Login page uses blank/neutral)</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-12">
                <div class="alert alert-info py-2 px-3 small d-flex align-items-center justify-content-between flex-wrap gap-2 mb-0">
                    <div>
                        <i class="bi bi-palette-fill me-1 text-primary"></i> <strong>Login Page Customizer:</strong> Set Left, Center, or Right panel layout, 3D/glass logo styling, dark/light font colors, and preview presets.
                    </div>
                    <a href="javascript:openAdminSubPage('<?= base_url('setting/admin/login-settings') ?>','Login Page Settings');" class="btn btn-sm btn-primary">Open Login Page Customizer &rarr;</a>
                </div>
            </div>

            <div class="col-12 mt-3"><hr><h6 class="mb-2">Pharmacy Information</h6></div>
            <div class="col-md-6">
                <label class="form-label">Pharmacy Name</label>
                <input type="text" class="form-control" id="pharmacy_name" value="<?= esc($pharmacy_name ?? '') ?>" placeholder="Pharmacy display name">
            </div>
            <div class="col-md-6">
                <label class="form-label">Pharmacy Phone</label>
                <input type="text" class="form-control" id="pharmacy_phone" value="<?= esc($pharmacy_phone ?? '') ?>" placeholder="Pharmacy phone">
            </div>
            <div class="col-md-8">
                <label class="form-label">Pharmacy Address</label>
                <input type="text" class="form-control" id="pharmacy_address" value="<?= esc($pharmacy_address ?? '') ?>" placeholder="Pharmacy address">
            </div>
            <div class="col-md-4">
                <label class="form-label">Pharmacy GST</label>
                <input type="text" class="form-control" id="pharmacy_gst" value="<?= esc($pharmacy_gst ?? '') ?>" placeholder="GSTIN">
            </div>
            <div class="col-md-6">
                <label class="form-label">Pharmacy Drug License (DL No.)</label>
                <input type="text" class="form-control" id="pharmacy_dl" value="<?= esc($pharmacy_dl ?? '') ?>" placeholder="e.g. UK-20B/12345, 21B/12346">
                <div class="form-text">Used on Pharmacy Bills / Procurement headers (<code>H_Med_DL</code> / <code>M_DL_NO</code>).</div>
            </div>
            <div class="col-md-6">
                <label class="form-label">Pharmacy ABDM HFR ID</label>
                <input type="text" class="form-control" id="pharmacy_hfr_id" value="<?= esc($pharmacy_hfr_id ?? '') ?>" placeholder="e.g. IN0510000123">
                <div class="form-text">ABDM Health Facility Registry (HFR) ID for the Pharmacy (<code>H_Med_HFR_ID</code>).</div>
            </div>
            <div class="col-md-7">
                <label class="form-label">Pharmacy Logo</label>
                <input type="file" class="form-control" id="pharmacy_logo" accept=".png,.jpg,.jpeg,.webp">
                <div class="form-text">Accepted: PNG, JPG, JPEG, WEBP</div>
            </div>
            <div class="col-md-5">
                <label class="form-label">Current Pharmacy Logo</label>
                <div id="pharmacy_logo_preview" class="border rounded p-2 text-center bg-light">
                    <?php if (!empty($pharmacy_logo_url ?? '')): ?>
                        <img src="<?= esc((string) $pharmacy_logo_url) ?>" alt="Pharmacy Logo" style="max-height:80px;max-width:100%;">
                        <div class="small text-muted mt-1"><?= esc((string) ($pharmacy_logo ?? '')) ?></div>
                    <?php else: ?>
                        <span class="text-muted small">No logo uploaded</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2 flex-wrap mt-3">
            <button type="button" class="btn btn-primary" id="btn_hospital_profile_save">Save Profile</button>
            <button type="button" class="btn btn-outline-danger" id="btn_hospital_logo_delete">Delete Logo</button>
            <button type="button" class="btn btn-outline-danger" id="btn_hospital_wallpaper_delete">Delete Wallpaper</button>
            <button type="button" class="btn btn-outline-danger" id="btn_pharmacy_logo_delete">Delete Pharmacy Logo</button>
            <button type="button" class="btn btn-outline-dark" id="btn_hospital_profile_reset">Reset All</button>
        </div>

        <div id="hospital_profile_msg" class="mt-3"></div>
    </div>
</div>

<script>
(function() {
    function getCsrfPair() {
        var input = document.querySelector('input[name="<?= csrf_token() ?>"]');
        if (!input) {
            return { name: '<?= csrf_token() ?>', value: '<?= csrf_hash() ?>' };
        }
        return { name: input.getAttribute('name'), value: input.value };
    }

    function updateCsrf(data) {
        if (!data || !data.csrfName || !data.csrfHash) {
            return;
        }
        var input = document.querySelector('input[name="' + data.csrfName + '"]');
        if (input) {
            input.value = data.csrfHash;
        }
    }

    function showMessage(type, text) {
        var cls = type === 'success' ? 'alert alert-success' : 'alert alert-danger';
        $('#hospital_profile_msg').html('<div class="' + cls + '">' + $('<div>').text(text || '').html() + '</div>');
    }

    function renderLogo(targetId, url, name) {
        var wrap = $('#' + targetId);
        if (!url) {
            wrap.html('<span class="text-muted small">No logo uploaded</span>');
            return;
        }
        var html = '<img src="' + url + '" alt="Logo" style="max-height:80px;max-width:100%;">'
            + '<div class="small text-muted mt-1">' + $('<div>').text(name || '').html() + '</div>';
        wrap.html(html);
    }

    function renderWallpaper(targetId, url, name) {
        var wrap = $('#' + targetId);
        if (!url) {
            wrap.html('<span class="text-muted small">No wallpaper uploaded (Login page uses blank/neutral)</span>');
            return;
        }
        var html = '<img src="' + url + '" alt="Wallpaper" style="max-height:80px;max-width:100%;object-fit:cover;border-radius:4px;">'
            + '<div class="small text-muted mt-1">' + $('<div>').text(name || '').html() + '</div>';
        wrap.html(html);
    }

    $('#btn_hospital_profile_save').on('click', function() {
        var name = ($('#hospital_name').val() || '').trim();
        var address = ($('#hospital_address_1').val() || '').trim();
        if (!name || !address) {
            showMessage('error', 'Hospital name and address are required.');
            return;
        }

        var csrf = getCsrfPair();
        var fd = new window.FormData();
        fd.append('hospital_name', name);
        fd.append('hospital_name_hindi', ($('#hospital_name_hindi').val() || '').trim());
        fd.append('hms_local_language', ($('#hms_local_language').val() || 'hi').trim());
        fd.append('hms_print_local_language', $('#hms_print_local_language').is(':checked') ? '1' : '0');
        fd.append('hospital_address_1', address);
        fd.append('hospital_address_2', ($('#hospital_address_2').val() || '').trim());
        fd.append('hospital_phone', ($('#hospital_phone').val() || '').trim());
        fd.append('hospital_email', ($('#hospital_email').val() || '').trim());
        fd.append('hospital_hfr_id', ($('#hospital_hfr_id').val() || '').trim());
        fd.append('footer_version', ($('#footer_version').val() || '').trim());
        fd.append('sidebar_auto_hide_seconds', ($('#sidebar_auto_hide_seconds').val() || '').trim());
        fd.append('idle_logoff_minutes', ($('#idle_logoff_minutes').val() || '20').trim());
        fd.append('nhcx_enabled', $('#nhcx_enabled').is(':checked') ? '1' : '0');
        fd.append('allow_image_preupload_edit', $('#allow_image_preupload_edit').is(':checked') ? '1' : '0');
        fd.append('opd_consult_v2_enabled', $('#opd_consult_v2_enabled').is(':checked') ? '1' : '0');
        fd.append('opd_ai_consult_beta_enabled', $('#opd_ai_consult_beta_enabled').is(':checked') ? '1' : '0');
        fd.append('pharmacy_name', ($('#pharmacy_name').val() || '').trim());
        fd.append('pharmacy_address', ($('#pharmacy_address').val() || '').trim());
        fd.append('pharmacy_phone', ($('#pharmacy_phone').val() || '').trim());
        fd.append('pharmacy_gst', ($('#pharmacy_gst').val() || '').trim());
        fd.append('pharmacy_dl', ($('#pharmacy_dl').val() || '').trim());
        fd.append('pharmacy_hfr_id', ($('#pharmacy_hfr_id').val() || '').trim());
        fd.append(csrf.name, csrf.value);

        var fileInput = document.getElementById('hospital_logo');
        if (fileInput && fileInput.files && fileInput.files.length > 0) {
            fd.append('hospital_logo', fileInput.files[0]);
        }
        var wallpaperInput = document.getElementById('hospital_wallpaper');
        if (wallpaperInput && wallpaperInput.files && wallpaperInput.files.length > 0) {
            fd.append('hospital_wallpaper', wallpaperInput.files[0]);
        }
        var pharmacyLogoInput = document.getElementById('pharmacy_logo');
        if (pharmacyLogoInput && pharmacyLogoInput.files && pharmacyLogoInput.files.length > 0) {
            fd.append('pharmacy_logo', pharmacyLogoInput.files[0]);
        }

        $.ajax({
            url: '<?= base_url('setting/admin/hospital-profile/save') ?>',
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            dataType: 'json'
        }).done(function(data) {
            updateCsrf(data || {});
            if ((data.update || 0) !== 1) {
                showMessage('error', data.error_text || 'Unable to save hospital profile.');
                return;
            }
            showMessage('success', data.error_text || 'Saved successfully.');
            if (fileInput) {
                fileInput.value = '';
            }
            if (wallpaperInput) {
                wallpaperInput.value = '';
            }
            if (pharmacyLogoInput) {
                pharmacyLogoInput.value = '';
            }
            renderLogo('hospital_logo_preview', data.logo_url || '', data.logo_name || '');
            renderWallpaper('hospital_wallpaper_preview', data.wallpaper_url || '', data.wallpaper_name || '');
            renderLogo('pharmacy_logo_preview', data.pharmacy_logo_url || '', data.pharmacy_logo_name || '');
        }).fail(function(xhr) {
            var data = (xhr && xhr.responseJSON) ? xhr.responseJSON : {};
            updateCsrf(data || {});
            showMessage('error', data.error_text || 'Server error while saving profile.');
        });
    });

    $('#btn_hospital_logo_delete').on('click', function() {
        if (!confirm('Delete hospital logo?')) {
            return;
        }
        var csrf = getCsrfPair();
        var payload = {};
        payload[csrf.name] = csrf.value;

        payload.type = 'hospital';

        $.post('<?= base_url('setting/admin/hospital-profile/delete-logo') ?>', payload, function(data) {
            updateCsrf(data || {});
            if ((data.update || 0) !== 1) {
                showMessage('error', data.error_text || 'Unable to delete logo.');
                return;
            }
            showMessage('success', data.error_text || 'Logo deleted.');
            renderLogo('hospital_logo_preview', '', '');
        }, 'json').fail(function(xhr) {
            var data = (xhr && xhr.responseJSON) ? xhr.responseJSON : {};
            updateCsrf(data || {});
            showMessage('error', data.error_text || 'Server error while deleting logo.');
        });
    });

    $('#btn_hospital_wallpaper_delete').on('click', function() {
        if (!confirm('Delete hospital login wallpaper?')) {
            return;
        }
        var csrf = getCsrfPair();
        var payload = {};
        payload[csrf.name] = csrf.value;
        payload.type = 'wallpaper';

        $.post('<?= base_url('setting/admin/hospital-profile/delete-logo') ?>', payload, function(data) {
            updateCsrf(data || {});
            if ((data.update || 0) !== 1) {
                showMessage('error', data.error_text || 'Unable to delete wallpaper.');
                return;
            }
            showMessage('success', data.error_text || 'Wallpaper deleted.');
            renderWallpaper('hospital_wallpaper_preview', '', '');
        }, 'json').fail(function(xhr) {
            var data = (xhr && xhr.responseJSON) ? xhr.responseJSON : {};
            updateCsrf(data || {});
            showMessage('error', data.error_text || 'Server error while deleting wallpaper.');
        });
    });

    $('#btn_pharmacy_logo_delete').on('click', function() {
        if (!confirm('Delete pharmacy logo?')) {
            return;
        }
        var csrf = getCsrfPair();
        var payload = {};
        payload[csrf.name] = csrf.value;
        payload.type = 'pharmacy';

        $.post('<?= base_url('setting/admin/hospital-profile/delete-logo') ?>', payload, function(data) {
            updateCsrf(data || {});
            if ((data.update || 0) !== 1) {
                showMessage('error', data.error_text || 'Unable to delete pharmacy logo.');
                return;
            }
            showMessage('success', data.error_text || 'Pharmacy logo deleted.');
            renderLogo('pharmacy_logo_preview', '', '');
        }, 'json').fail(function(xhr) {
            var data = (xhr && xhr.responseJSON) ? xhr.responseJSON : {};
            updateCsrf(data || {});
            showMessage('error', data.error_text || 'Server error while deleting pharmacy logo.');
        });
    });

    $('#btn_hospital_profile_reset').on('click', function() {
        if (!confirm('Reset hospital name, address, phone and logo?')) {
            return;
        }
        var csrf = getCsrfPair();
        var payload = {};
        payload[csrf.name] = csrf.value;

        $.post('<?= base_url('setting/admin/hospital-profile/reset') ?>', payload, function(data) {
            updateCsrf(data || {});
            if ((data.update || 0) !== 1) {
                showMessage('error', data.error_text || 'Unable to reset profile settings.');
                return;
            }

            $('#hospital_name').val('');
            $('#hospital_name_hindi').val('');
            $('#hms_local_language').val('hi');
            $('#hms_print_local_language').prop('checked', true);
            $('#hospital_address_1').val('');
            $('#hospital_address_2').val('');
            $('#hospital_phone').val('');
            $('#hospital_email').val('');
            $('#hospital_hfr_id').val('');
            $('#footer_version').val('');
            $('#sidebar_auto_hide_seconds').val('7');
            $('#allow_image_preupload_edit').prop('checked', false);
            $('#pharmacy_name').val('');
            $('#pharmacy_address').val('');
            $('#pharmacy_phone').val('');
            $('#pharmacy_gst').val('');
            var fileInput = document.getElementById('hospital_logo');
            if (fileInput) {
                fileInput.value = '';
            }
            var wallpaperInput = document.getElementById('hospital_wallpaper');
            if (wallpaperInput) {
                wallpaperInput.value = '';
            }
            var pharmacyLogoInput = document.getElementById('pharmacy_logo');
            if (pharmacyLogoInput) {
                pharmacyLogoInput.value = '';
            }
            renderLogo('hospital_logo_preview', '', '');
            renderWallpaper('hospital_wallpaper_preview', '', '');
            renderLogo('pharmacy_logo_preview', '', '');
            showMessage('success', data.error_text || 'Profile reset completed.');
        }, 'json').fail(function(xhr) {
            var data = (xhr && xhr.responseJSON) ? xhr.responseJSON : {};
            updateCsrf(data || {});
            showMessage('error', data.error_text || 'Server error while resetting profile.');
        });
    });
})();
</script>
