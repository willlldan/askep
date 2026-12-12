<?php
$submission_id = $_GET['submission_id'] ?? null;

// $currentTab dan $tabs didefiniskan di tab.php, pastikan sudah include tab.php sebelum menggunakan variabel ini
$index = array_search($currentTab, $tabs);
$prevTab = $tabs[$index - 1] ?? null;
$nextTab = $tabs[$index + 1] ?? null;

function buildTabUrl($tab, $submission_id)
{
    $page = $_GET['page'] ?? 'maternitas/pengkajian_antenatal_care';
    $url = "index.php?page=" . $page . "&tab={$tab}";
    if ($submission_id) $url .= "&submission_id={$submission_id}";
    return $url;
}

?>


<script>
    // $existingData sudah didefinisikan di halm sebelumnya
    const existingData = <?= json_encode($existing_data) ?>;
</script>


<!-- ================================ -->
<!-- SECTION KOMENTAR & ACTION DOSEN -->
<!-- ================================ -->
<div class="card mt-3">
    <div class="card-body">
        <h5 class="card-title"><strong>Komentar</strong></h5>

        <!-- List komentar -->
        <?php if (!empty($comments)): ?>
            <?php foreach ($comments as $cmt): ?>
                <div class="alert alert-warning">
                    <strong><?= htmlspecialchars($cmt['dosen_name']) ?></strong>
                    <small class="text-muted ms-2"><?= date('d/m/Y H:i', strtotime($cmt['created_at'])) ?></small>
                    <p class="mb-0 mt-1"><?= htmlspecialchars($cmt['comment']) ?></p>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="text-muted">Belum ada komentar.</p>
        <?php endif; ?>

        <!-- Form komentar + action (khusus reviewer) -->
        <!-- $is_dosen dan $section_status didefinisikan di file sebelumnya -->
        <?php if ($is_dosen): ?>
            <?php
                $currentReviewerStatus = ($level === 'Preceptor') ? ($section_preceptor_status ?? null) : ($section_dosen_status ?? null);
            ?>
            <form action="" method="POST">
                <?php if ($currentReviewerStatus !== 'approved'): ?>
                <div class="row mb-3">
                    <label class="col-sm-2 col-form-label"><strong>Komentar</strong></label>
                    <div class="col-sm-9">
                        <textarea name="comment" class="form-control" rows="3"
                            placeholder="Tulis komentar (wajib jika meminta revisi)..."></textarea>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-sm-11 d-flex justify-content-between">
                        <div>
                            <button type="submit" name="action" value="revision" class="btn btn-warning">
                                Minta Revisi
                            </button>
                        </div>
                        <div>
                            <button type="submit" name="action" value="approve" class="btn btn-success" id="btn-approve">
                                Approve
                            </button>
                        </div>
                    </div>
                </div>
                <?php elseif ($currentReviewerStatus === 'approved'): ?>
                    <div class="row mb-3">
                        <div class="col-sm-11 d-flex justify-content-end">
                            <button type="submit" name="action" value="cancel_approval" class="btn btn-warning" id="btn-cancel-approve">
                                Cancel Approval
                            </button>
                        </div>
                    </div>
                <?php endif; ?>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="d-flex justify-content-between mt-4">
    <!-- Tombol Sebelumnya -->
    <?php if ($prevTab): ?>
        <a href="<?= htmlspecialchars(buildTabUrl($prevTab, $submission_id)) ?>" class="btn btn-secondary js-nav-tab" data-nav-type="prev">
            Sebelumnya
        </a>
    <?php else: ?>
        <div></div>
    <?php endif; ?>

    <!-- Tombol Selanjutnya atau Submit -->
    <?php if ($nextTab): ?>
        <a href="<?= htmlspecialchars(buildTabUrl($nextTab, $submission_id)) ?>" class="btn btn-primary js-nav-tab" data-nav-type="next">
            Selanjutnya
        </a>
    <?php elseif (!empty($can_submit)): ?>
        <div class="d-flex flex-column align-items-end">
            <form action="" method="POST" class="mb-1">
                <input type="hidden" name="action" value="submit_to_dosen">
                <button type="submit" class="btn btn-primary" id="btn-submit-dosen">
                    Submit ke Dosen
                </button>
            </form>
            <p class="text-muted mb-0 small">Pastikan semua data sudah benar sebelum submit.</p>
        </div>
    <?php endif; ?>
</div>

<script src="assets/vendor/sweetalert2/package/dist/sweetalert2.all.min.js"></script>
<script>
    function autoResizeTextarea(el) {
        if (!el || !el.matches || !el.matches('textarea')) return;
        el.style.height = 'auto';
        el.style.overflowY = 'hidden';
        var style = window.getComputedStyle(el);
        var borderHeight = (parseFloat(style.borderTopWidth) || 0) + (parseFloat(style.borderBottomWidth) || 0);
        el.style.height = (el.scrollHeight + borderHeight) + 'px';
    }

    function autoResizeAllTextareas(scope = document) {
        if (!scope || typeof scope.querySelectorAll !== 'function') {
            scope = document;
        }

        scope.querySelectorAll('textarea').forEach(autoResizeTextarea);
    }

    function observeTextareaResizing() {
        if (!window.MutationObserver || !document.body) return;

        const observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(mutation) {
                mutation.addedNodes.forEach(function(node) {
                    if (node.nodeType !== 1) return;

                    if (node.matches && node.matches('textarea')) {
                        autoResizeTextarea(node);
                    }

                    if (node.querySelectorAll) {
                        node.querySelectorAll('textarea').forEach(autoResizeTextarea);
                    }
                });
            });
        });

        observer.observe(document.body, { childList: true, subtree: true });
    }

    function initFooterTextareaResize() {
        autoResizeAllTextareas();
        document.addEventListener('input', function(event) {
            autoResizeTextarea(event.target);
        });
        observeTextareaResizing();
    }
    

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initFooterTextareaResize);
    } else {
        initFooterTextareaResize();
    }

    window.addEventListener('load', function() {
        autoResizeAllTextareas();
    });

    document.addEventListener('DOMContentLoaded', function() {
        var mainForm = document.querySelector('form.needs-validation[action=""]');
        var isDirty = false;
        var initialSnapshot = '';

        function snapshotForm(form) {
            return new URLSearchParams(new FormData(form)).toString();
        }

        if (mainForm) {
            initialSnapshot = snapshotForm(mainForm);

            var markDirty = function() {
                isDirty = snapshotForm(mainForm) !== initialSnapshot;
            };

            mainForm.addEventListener('input', markDirty);
            mainForm.addEventListener('change', markDirty);
            mainForm.addEventListener('submit', function() {
                isDirty = false;
            });

            document.querySelectorAll('.js-nav-tab, .custom-tabs .nav-link').forEach(function(link) {
                link.addEventListener('click', function(e) {
                    if (!isDirty) return;

                    e.preventDefault();
                    var targetUrl = link.getAttribute('href');

                    Swal.fire({
                        title: 'Perubahan belum disimpan',
                        text: 'Silakan simpan data terlebih dahulu agar perubahan tidak hilang. Apakah Anda tetap ingin melanjutkan ke section lain?',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Tetap Pindah',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.location.href = targetUrl;
                        }
                    });
                });
            });
            
        }

        // SweetAlert confirmation for Approve
        var approveBtn = document.getElementById('btn-approve');
        if (approveBtn) {
            approveBtn.addEventListener('click', function(e) {
                e.preventDefault();
                Swal.fire({
                    title: 'Apakah Anda yakin?',
                    text: 'Anda akan menyetujui data ini.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Setujui!',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        approveBtn.closest('form').requestSubmit(approveBtn);
                    }
                });
            });
        }

        // SweetAlert confirmation for Cancel Approval
        var cancelApproveBtn = document.getElementById('btn-cancel-approve');
        if (cancelApproveBtn) {
            cancelApproveBtn.addEventListener('click', function(e) {
                e.preventDefault();
                Swal.fire({
                    title: 'Apakah Anda yakin?',
                    text: 'Anda akan membatalkan persetujuan.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Batalkan!',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        cancelApproveBtn.closest('form').requestSubmit(cancelApproveBtn);
                    }
                });
            });
        }

        // SweetAlert confirmation for Submit to Dosen
        var submitToDosenBtn = document.getElementById('btn-submit-dosen');
        if (submitToDosenBtn) {
            submitToDosenBtn.addEventListener('click', function(e) {
                e.preventDefault();
                Swal.fire({
                    title: 'Apakah Anda yakin?',
                    text: 'Pastikan semua data sudah benar sebelum submit.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Submit!',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        submitToDosenBtn.closest('form').submit();
                    }
                });
            });
        }

    });
</script>
