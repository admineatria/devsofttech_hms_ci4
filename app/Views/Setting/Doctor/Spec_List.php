<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between flex-wrap gap-2 border-bottom">
        <div>
            <h4 class="card-title mb-0 fw-bold text-dark">
                <i class="bi bi-journal-medical text-primary me-1"></i> Medical Specialities
            </h4>
            <div class="text-muted small">Add, rename, or remove specialities assigned to doctors</div>
        </div>
        <div class="card-tools ms-auto">
            <button class="btn btn-outline-secondary btn-sm" type="button" onclick="load_form_div('<?= base_url('setting/admin/doctor') ?>','maindiv','Doctor Master');">
                <i class="bi bi-arrow-left me-1"></i> Back to Doctor List
            </button>
        </div>
    </div>
    <div class="card-body p-3">
        <?php $message = $message ?? session('message'); ?>
        <?php $errors = $errors ?? session('errors'); ?>
        <?php if (! empty($message)) : ?>
            <div class="alert alert-success py-2 small"><i class="bi bi-check-circle me-1"></i><?= esc($message) ?></div>
        <?php endif ?>
        <?php if (! empty($errors)) : ?>
            <div class="alert alert-danger py-2 small">
                <?php foreach ((array) $errors as $error) : ?>
                    <div><i class="bi bi-exclamation-circle me-1"></i><?= esc($error) ?></div>
                <?php endforeach ?>
            </div>
        <?php endif ?>

        <form class="row g-2 align-items-end bg-light p-3 rounded border mb-3" id="specCreateForm" action="<?= base_url('setting/admin/doctor/specs/create') ?>" method="post">
            <?= csrf_field() ?>
            <div class="col-md-7">
                <label class="form-label small fw-semibold text-secondary mb-1" for="SpecName">New Speciality Name</label>
                <input class="form-control form-control-sm" id="SpecName" name="SpecName" type="text" placeholder="e.g., Cardiology, General Medicine" required>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i> Add Speciality
                </button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 border">
                <thead class="table-light">
                    <tr>
                        <th style="width: 56px;">#</th>
                        <th>Speciality Name</th>
                        <th style="width: 170px;" class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (! empty($specs)) : ?>
                        <?php foreach ($specs as $index => $spec) : ?>
                            <tr>
                                <td class="text-muted small"><?= $index + 1 ?></td>
                                <td>
                                    <input class="form-control form-control-sm" type="text" value="<?= esc($spec->SpecName ?? '') ?>" data-id="<?= esc($spec->id ?? '') ?>">
                                </td>
                                <td class="text-end text-nowrap">
                                    <button type="button" class="btn btn-success btn-sm me-1" onclick="updateSpec(this)">
                                        <i class="bi bi-check-lg"></i> Save
                                    </button>
                                    <button type="button" class="btn btn-outline-danger btn-sm" onclick="deleteSpec(<?= (int) ($spec->id ?? 0) ?>)">
                                        <i class="bi bi-trash3"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach ?>
                    <?php else : ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted py-4">No specialities found.</td>
                        </tr>
                    <?php endif ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    (function() {
        var form = document.getElementById('specCreateForm');
        if (!form || !window.jQuery) {
            return;
        }

        $(form).on('submit', function(event) {
            event.preventDefault();
            $.post($(form).attr('action'), $(form).serialize())
                .done(function(html) {
                    $('#maindiv').html(html);
                })
                .fail(function() {
                    alert('Request failed. Please try again.');
                });
        });
    })();

    function updateSpec(button) {
        if (!window.jQuery) {
            return;
        }
        var row = button.closest('tr');
        var input = row ? row.querySelector('input[data-id]') : null;
        if (!input) {
            return;
        }
        var data = {
            id: input.getAttribute('data-id'),
            SpecName: input.value
        };
        data['<?= csrf_token() ?>'] = '<?= csrf_hash() ?>';

        $.post('<?= base_url('setting/admin/doctor/specs/update') ?>', data)
            .done(function(html) {
                $('#maindiv').html(html);
            })
            .fail(function() {
                alert('Request failed. Please try again.');
            });
    }

    function deleteSpec(id) {
        if (!window.jQuery) {
            return;
        }
        if (!confirm('Delete this speciality?')) {
            return;
        }
        var data = { id: id };
        data['<?= csrf_token() ?>'] = '<?= csrf_hash() ?>';

        $.post('<?= base_url('setting/admin/doctor/specs/delete') ?>', data)
            .done(function(html) {
                $('#maindiv').html(html);
            })
            .fail(function() {
                alert('Request failed. Please try again.');
            });
    }
</script>
