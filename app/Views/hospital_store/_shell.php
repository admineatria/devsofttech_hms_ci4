<style>
.hsm-app {
    font-family: inherit;
}
.hsm-topbar {
    background: #fff;
    border: 1px solid #e3e8f2;
    border-radius: 12px;
    padding: .75rem 1rem;
    margin-bottom: 1rem;
    box-shadow: 0 2px 12px rgba(1, 41, 112, 0.05);
}
.hsm-title-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: .75rem;
    margin-bottom: .65rem;
}
.hsm-brand {
    display: flex;
    align-items: center;
    gap: .65rem;
}
.hsm-brand-icon {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    background: linear-gradient(135deg, #4154f1, #2639c9);
    color: #fff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.15rem;
}
.hsm-brand h4 {
    margin: 0;
    font-size: 1.1rem;
    font-weight: 700;
    color: #012970;
}
.hsm-brand small {
    color: #6c757d;
    font-size: .78rem;
}
.hsm-nav {
    display: flex;
    flex-wrap: wrap;
    gap: .35rem;
    border-top: 1px solid #eef2f8;
    padding-top: .65rem;
}
.hsm-nav-btn {
    display: inline-flex;
    align-items: center;
    gap: .4rem;
    padding: .42rem .78rem;
    border-radius: 8px;
    font-size: .84rem;
    font-weight: 600;
    color: #344767;
    background: #f6f9ff;
    border: 1px solid transparent;
    text-decoration: none;
    cursor: pointer;
    transition: all .15s ease;
}
.hsm-nav-btn:hover {
    background: #e9effd;
    color: #4154f1;
}
.hsm-nav-btn.active {
    background: #4154f1;
    color: #fff;
    box-shadow: 0 3px 10px rgba(65, 84, 241, 0.25);
}
.hsm-card {
    background: #fff;
    border: 1px solid #e6ebf5;
    border-radius: 12px;
    box-shadow: 0 2px 12px rgba(1, 41, 112, 0.04);
    margin-bottom: 1rem;
}
.hsm-card-header {
    padding: .75rem 1rem;
    border-bottom: 1px solid #eef2f8;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: .5rem;
}
.hsm-card-header h5, .hsm-card-header h6 {
    margin: 0;
    font-weight: 700;
    color: #012970;
}
.hsm-card-body {
    padding: 1rem;
}
.hsm-kpi {
    background: #fff;
    border: 1px solid #e6ebf5;
    border-radius: 12px;
    padding: .85rem 1rem;
    height: 100%;
    transition: transform .15s ease;
}
.hsm-kpi:hover {
    transform: translateY(-2px);
}
.hsm-kpi-label {
    font-size: .76rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: .03em;
    color: #6c757d;
}
.hsm-kpi-value {
    font-size: 1.45rem;
    font-weight: 700;
    color: #012970;
    line-height: 1.25;
    margin-top: .2rem;
}
.hsm-badge-ha { background: #dc3545; color: #fff; font-size: .7rem; padding: 2px 6px; border-radius: 4px; font-weight: 700; }
.hsm-badge-lasa { background: #ffc107; color: #212529; font-size: .7rem; padding: 2px 6px; border-radius: 4px; font-weight: 700; }
.hsm-badge-cold { background: #0dcaf0; color: #052c65; font-size: .7rem; padding: 2px 6px; border-radius: 4px; font-weight: 700; }
.hsm-badge-imp { background: #6f42c1; color: #fff; font-size: .7rem; padding: 2px 6px; border-radius: 4px; font-weight: 700; }
.hsm-subnav {
    display: flex;
    flex-wrap: wrap;
    gap: .4rem;
    margin-bottom: 1rem;
}
.hsm-subnav .btn {
    border-radius: 8px;
    font-weight: 600;
    font-size: .82rem;
}
</style>

<div class="hsm-app" id="hsm-app-root">
    <input type="hidden" id="hsm_csrf_name" value="<?= esc(csrf_token()) ?>">
    <input type="hidden" id="hsm_csrf_hash" value="<?= esc(csrf_hash()) ?>">

    <div class="hsm-topbar">
        <div class="hsm-title-row">
            <div class="hsm-brand">
                <span class="hsm-brand-icon"><i class="bi bi-box-seam"></i></span>
                <div>
                    <h4>Hospital Store Stock</h4>
                    <small>Central Store, PO &amp; GRN, Department/OT &amp; Patient Issue — FEFO &amp; Batch Traceability</small>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-sm btn-outline-primary" onclick="hsmLoad('<?= base_url('Storestock/po/new') ?>', 'po')">
                    <i class="bi bi-file-earmark-plus"></i> New PO
                </button>
                <button type="button" class="btn btn-sm btn-outline-success" onclick="hsmLoad('<?= base_url('Storestock/grn/new') ?>', 'grn')">
                    <i class="bi bi-truck"></i> New GRN
                </button>
                <button type="button" class="btn btn-sm btn-primary" onclick="hsmLoad('<?= base_url('Storestock/issue/patient') ?>', 'issue')">
                    <i class="bi bi-person-check"></i> Patient Issue
                </button>
            </div>
        </div>

        <div class="hsm-nav" id="hsm-main-nav">
            <a class="hsm-nav-btn <?= ($activeSection ?? 'dashboard') === 'dashboard' ? 'active' : '' ?>" data-sec="dashboard"
               href="javascript:void(0)" onclick="hsmLoad('<?= base_url('Storestock/dashboard') ?>', 'dashboard')">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
            <a class="hsm-nav-btn <?= ($activeSection ?? '') === 'masters' ? 'active' : '' ?>" data-sec="masters"
               href="javascript:void(0)" onclick="hsmLoad('<?= base_url('Storestock/masters/items') ?>', 'masters')">
                <i class="bi bi-boxes"></i> Masters
            </a>
            <a class="hsm-nav-btn <?= ($activeSection ?? '') === 'po' ? 'active' : '' ?>" data-sec="po"
               href="javascript:void(0)" onclick="hsmLoad('<?= base_url('Storestock/po') ?>', 'po')">
                <i class="bi bi-cart-check"></i> Purchase Orders
            </a>
            <a class="hsm-nav-btn <?= ($activeSection ?? '') === 'grn' ? 'active' : '' ?>" data-sec="grn"
               href="javascript:void(0)" onclick="hsmLoad('<?= base_url('Storestock/grn') ?>', 'grn')">
                <i class="bi bi-clipboard-check"></i> GRN &amp; Returns
            </a>
            <a class="hsm-nav-btn <?= ($activeSection ?? '') === 'ledger' ? 'active' : '' ?>" data-sec="ledger"
               href="javascript:void(0)" onclick="hsmLoad('<?= base_url('Storestock/supplier-ledger') ?>', 'ledger')">
                <i class="bi bi-journal-bookmark"></i> Supplier Ledger
            </a>
            <a class="hsm-nav-btn <?= ($activeSection ?? '') === 'issue' ? 'active' : '' ?>" data-sec="issue"
               href="javascript:void(0)" onclick="hsmLoad('<?= base_url('Storestock/issue/indents') ?>', 'issue')">
                <i class="bi bi-arrow-left-right"></i> Issue &amp; Transfers
            </a>
            <a class="hsm-nav-btn <?= ($activeSection ?? '') === 'stock' ? 'active' : '' ?>" data-sec="stock"
               href="javascript:void(0)" onclick="hsmLoad('<?= base_url('Storestock/stock') ?>', 'stock')">
                <i class="bi bi-layers"></i> Live Stock
            </a>
            <a class="hsm-nav-btn <?= ($activeSection ?? '') === 'opening' ? 'active' : '' ?>" data-sec="opening"
               href="javascript:void(0)" onclick="hsmLoad('<?= base_url('Storestock/opening-stock') ?>', 'opening')">
                <i class="bi bi-box-arrow-in-down"></i> Opening Stock
            </a>
            <a class="hsm-nav-btn <?= ($activeSection ?? '') === 'nabh' ? 'active' : '' ?>" data-sec="nabh"
               href="javascript:void(0)" onclick="hsmLoad('<?= base_url('Storestock/nabh') ?>', 'nabh')">
                <i class="bi bi-shield-check"></i> Safety &amp; Recall
            </a>
            <a class="hsm-nav-btn <?= ($activeSection ?? '') === 'reports' ? 'active' : '' ?>" data-sec="reports"
               href="javascript:void(0)" onclick="hsmLoad('<?= base_url('Storestock/reports') ?>', 'reports')">
                <i class="bi bi-bar-chart-line"></i> Reports
            </a>
            <a class="hsm-nav-btn ms-auto" data-sec="help"
               href="<?= base_url('help?module=store_stock') ?>" target="_blank" rel="noopener"
               style="background:#eef7f1; color:#146c43;">
                <i class="bi bi-book"></i> Help &amp; Training Guide <i class="bi bi-box-arrow-up-right" style="font-size:.72rem;"></i>
            </a>
        </div>
    </div>

    <div id="hsm-alert-box"></div>
    <div id="hsm-workspace">
        <?= $dashboardHtml ?? '' ?>
    </div>
</div>

<script>
window.hsmGetCsrf = function () {
    return {
        name: $('#hsm_csrf_name').val() || '<?= esc(csrf_token()) ?>',
        hash: $('#hsm_csrf_hash').val() || '<?= esc(csrf_hash()) ?>'
    };
};

window.hsmUpdateCsrf = function (res) {
    if (res && res.csrf_name && res.csrf_hash) {
        $('#hsm_csrf_name').val(res.csrf_name);
        $('#hsm_csrf_hash').val(res.csrf_hash);
        $('input[name="' + res.csrf_name + '"]').val(res.csrf_hash);
    }
};

window.hsmNotify = function (type, msg) {
    var cls = type === 'success' ? 'alert-success' : (type === 'warning' ? 'alert-warning' : 'alert-danger');
    var html = '<div class="alert ' + cls + ' alert-dismissible fade show py-2 px-3 mb-2" role="alert">' +
        $('<div>').text(msg || '').html() +
        '<button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button></div>';
    $('#hsm-alert-box').html(html);
    setTimeout(function () {
        $('#hsm-alert-box .alert').fadeOut(400, function () { $(this).remove(); });
    }, 4500);
};

window.hsmPost = function (url, data, onSuccess, onError) {
    var csrf = window.hsmGetCsrf();
    if (typeof data === 'string') {
        data += '&' + encodeURIComponent(csrf.name) + '=' + encodeURIComponent(csrf.hash);
    } else if (data && typeof data === 'object') {
        data[csrf.name] = csrf.hash;
    } else {
        data = {};
        data[csrf.name] = csrf.hash;
    }
    $.ajax({
        url: url,
        type: 'POST',
        data: data,
        dataType: 'json',
        success: function (res) {
            window.hsmUpdateCsrf(res);
            if (res && res.ok) {
                if (onSuccess) onSuccess(res);
            } else {
                var errMsg = (res && res.error) ? res.error : 'Operation failed.';
                window.hsmNotify('error', errMsg);
                if (onError) onError(res);
            }
        },
        error: function (xhr) {
            var res = xhr.responseJSON || null;
            window.hsmUpdateCsrf(res);
            var errMsg = (res && res.error) ? res.error : ('Request failed (' + xhr.status + ')');
            window.hsmNotify('error', errMsg);
            if (onError) onError(res);
        }
    });
};

window.hsmLoad = function (url, section) {
    if (section) {
        $('#hsm-main-nav .hsm-nav-btn').removeClass('active');
        $('#hsm-main-nav .hsm-nav-btn[data-sec="' + section + '"]').addClass('active');
    }
    $('#hsm-workspace').html('<div class="text-center py-5 text-muted"><div class="spinner-border spinner-border-sm me-2"></div>Loading...</div>');
    $.get(url, function (html) {
        $('#hsm-workspace').html(html);
    }).fail(function (xhr) {
        $('#hsm-workspace').html('<div class="alert alert-danger">Failed to load section (' + xhr.status + ').</div>');
    });
};
</script>
