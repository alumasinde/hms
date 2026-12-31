<!-- views/patient/view.php -->
<?php
$canEdit = Auth::can('create_patient') || Auth::can('create_visit');
$age = null;
if ($patient->birth_date) {
    $age = (new DateTime($patient->birth_date))->diff(new DateTime())->y;
}
$visitStatusBadge = [
    'waiting' => 'badge-warning', 'in-consultation' => 'badge-primary', 'in-lab' => 'badge-info',
    'in-pharmacy' => 'badge-info', 'completed' => 'badge-success', 'cancelled' => 'badge-danger'
];
$rxBadge = ['pending' => 'badge-warning', 'partial' => 'badge-info', 'dispensed' => 'badge-success', 'cancelled' => 'badge-danger'];
?>
<div class="pv">
    <!-- Header -->
    <div class="pv-head">
        <div class="pv-id">
            <h1><?php echo htmlspecialchars($patient->name); ?></h1>
            <div class="pv-chips">
                <span class="chip"><i class="fas fa-hashtag"></i><?php echo htmlspecialchars($patient->patient_no ?? '-'); ?></span>
                <?php if ($patient->gender): ?><span class="chip"><?php echo ucfirst($patient->gender); ?></span><?php endif; ?>
                <?php if ($age !== null): ?><span class="chip"><?php echo $age; ?> yrs</span><?php endif; ?>
                <?php if ($patient->blood_type): ?><span class="chip"><?php echo $patient->blood_type; ?></span><?php endif; ?>
                <span class="chip muted-chip"><?php echo $patient->visits_count ?? 0; ?> visits · last <?php echo $patient->last_visit ? time_elapsed_string($patient->last_visit) : '-'; ?> · reg <?php echo date('d M Y', strtotime($patient->created_at)); ?></span>
            </div>
        </div>
        <div class="pv-actions">
            <a href="<?php echo BASE_URL; ?>patient/list" class="pbtn ghost"><i class="fas fa-arrow-left"></i> Back</a>
            <?php if (Auth::can('create_patient')): ?>
                <a href="<?php echo BASE_URL; ?>patient/edit/<?php echo $patient->id; ?>" class="pbtn"><i class="fas fa-edit"></i> Edit</a>
            <?php endif; ?>
            <?php if (Auth::can('create_visit')): ?>
                <a href="<?php echo BASE_URL; ?>visit/create?patient_id=<?php echo $patient->id; ?>" class="pbtn"><i class="fas fa-notes-medical"></i> Record visit</a>
            <?php endif; ?>
            <?php if (Auth::can('create_prescription')): ?>
                <a href="<?php echo BASE_URL; ?>prescription/create?patient_id=<?php echo $patient->id; ?>" class="pbtn"><i class="fas fa-prescription"></i> Prescription</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="pv-cols">
        <!-- Left: personal info + admin record -->
        <div class="pv-col">
            <div class="card">
                <div class="card-header"><h3><i class="fas fa-user-circle"></i> Personal information</h3></div>
                <div class="card-body flush">
                    <table class="kv">
                        <tr><th>ID number</th><td><?php echo htmlspecialchars($patient->national_id ?? '-'); ?></td></tr>
                        <tr><th>Date of birth</th><td><?php echo $patient->birth_date ? date('Y-m-d', strtotime($patient->birth_date)) . " ({$age} yrs)" : '-'; ?></td></tr>
                        <tr><th>Phone</th><td><?php echo $patient->phone ? '<a href="tel:' . $patient->phone . '">' . htmlspecialchars($patient->phone) . '</a>' : '-'; ?></td></tr>
                        <?php if (!empty($patient->email)): ?><tr><th>Email</th><td><a href="mailto:<?php echo $patient->email; ?>"><?php echo htmlspecialchars($patient->email); ?></a></td></tr><?php endif; ?>
                        <?php if (!empty($patient->address) || !empty($patient->county)): ?>
                        <tr><th>Address</th><td>
                            <?php echo htmlspecialchars($patient->address ?? ''); ?>
                            <?php if (!empty($patient->sub_county) || !empty($patient->county)): ?>
                                <div class="muted"><?php echo htmlspecialchars(trim(($patient->sub_county ? $patient->sub_county . ', ' : '') . ($patient->county ?? ''))); ?></div>
                            <?php endif; ?>
                        </td></tr>
                        <?php endif; ?>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3><i class="fas fa-users"></i> Next of kin</h3></div>
                <div class="card-body flush">
                    <?php if (empty($patient->kin)): ?>
                        <p class="pv-empty">No emergency contacts recorded</p>
                    <?php else: ?>
                        <table class="kv tight">
                            <?php foreach ($patient->kin as $kin): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($kin->name); ?></strong>
                                    <?php echo $kin->is_primary ? '<span class="mini-badge on">primary</span>' : ''; ?>
                                </td>
                                <td class="muted"><?php echo htmlspecialchars($kin->relationship); ?> · <?php echo htmlspecialchars($kin->phone); ?></td>
                                <td class="act">
                                    <?php if ($canEdit): ?>
                                    <form method="POST" action="<?php echo BASE_URL; ?>patient/deleteKin/<?php echo $patient->id; ?>/<?php echo $kin->id; ?>" onsubmit="return confirm('Remove contact?')">
                                        <?php echo csrf_field(); ?>
                                        <button type="submit" class="btn-del"><i class="fas fa-trash"></i></button>
                                    </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </table>
                    <?php endif; ?>
                    <?php if ($canEdit): ?>
                    <form method="POST" action="<?php echo BASE_URL; ?>patient/addKin/<?php echo $patient->id; ?>" class="ext-form">
                        <?php echo csrf_field(); ?>
                        <input type="text" name="name" placeholder="Name" required>
                        <input type="text" name="relationship" placeholder="Relationship" required>
                        <input type="text" name="phone" placeholder="Phone" required>
                        <label class="chk"><input type="checkbox" name="is_primary" value="1"> Primary</label>
                        <button type="submit" class="btn-add"><i class="fas fa-plus"></i></button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-id-card"></i> Insurance</h3>
                    <?php if (Auth::can('manage_insurance')): ?>
                        <a href="<?php echo BASE_URL; ?>insurance/assign?patient_id=<?php echo $patient->id; ?>" class="btn-add-small"><i class="fas fa-plus"></i> Assign</a>
                    <?php endif; ?>
                </div>
                <div class="card-body flush">
                    <?php if (empty($patient->insurance)): ?>
                        <p class="pv-empty">Cash / self-pay patient</p>
                    <?php else: ?>
                        <table class="kv tight">
                            <?php foreach ($patient->insurance as $pi): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($pi->insurer_name); ?></strong>
                                    <?php echo $pi->is_active ? '<span class="mini-badge on">active</span>' : '<span class="mini-badge off">inactive</span>'; ?>
                                </td>
                                <td class="muted">
                                    <?php echo strtoupper($pi->payer_type); ?> · <?php echo htmlspecialchars($pi->member_no); ?>
                                    <?php echo $pi->policy_name ? ' · ' . htmlspecialchars($pi->policy_name) : ''; ?>
                                    <?php echo $pi->valid_to ? ' · until ' . $pi->valid_to : ''; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </table>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3><i class="fas fa-folder-open"></i> Documents</h3></div>
                <div class="card-body flush">
                    <?php if (empty($patient->documents)): ?>
                        <p class="pv-empty">No documents uploaded</p>
                    <?php else: ?>
                        <table class="kv tight">
                            <?php foreach ($patient->documents as $doc): ?>
                            <tr>
                                <td><a href="<?php echo BASE_URL; ?>patient/document/<?php echo $doc->id; ?>" target="_blank"><i class="fas fa-file"></i> <?php echo htmlspecialchars($doc->title); ?></a></td>
                                <td class="muted"><?php echo str_replace('-', ' ', ucfirst($doc->doc_type)); ?> · <?php echo date('d M Y', strtotime($doc->created_at)); ?></td>
                                <td class="act">
                                    <?php if ($canEdit): ?>
                                    <form method="POST" action="<?php echo BASE_URL; ?>patient/deleteDocument/<?php echo $patient->id; ?>/<?php echo $doc->id; ?>" onsubmit="return confirm('Delete document?')">
                                        <?php echo csrf_field(); ?>
                                        <button type="submit" class="btn-del"><i class="fas fa-trash"></i></button>
                                    </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </table>
                    <?php endif; ?>
                    <?php if ($canEdit): ?>
                    <form method="POST" action="<?php echo BASE_URL; ?>patient/uploadDocument/<?php echo $patient->id; ?>" enctype="multipart/form-data" class="ext-form">
                        <?php echo csrf_field(); ?>
                        <input type="text" name="title" placeholder="Title">
                        <select name="doc_type">
                            <option value="national-id">National ID</option>
                            <option value="referral-letter">Referral letter</option>
                            <option value="insurance-card">Insurance card</option>
                            <option value="consent">Consent</option>
                            <option value="lab-form">Lab form</option>
                            <option value="other">Other</option>
                        </select>
                        <input type="file" name="document" accept=".pdf,.jpg,.jpeg,.png" required>
                        <button type="submit" class="btn-add"><i class="fas fa-upload"></i></button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Right: clinical -->
        <div class="pv-col">
            <div class="card">
                <div class="card-header"><h3><i class="fas fa-exclamation-triangle"></i> Allergies &amp; conditions</h3></div>
                <div class="card-body flush">
                    <?php if (empty($patient->allergies) && empty($patient->conditions)): ?>
                        <p class="pv-empty">None recorded</p>
                    <?php endif; ?>
                    <?php if (!empty($patient->allergies)): ?>
                        <table class="kv tight">
                            <?php foreach ($patient->allergies as $a): ?>
                            <tr>
                                <td><span class="sev sev-<?php echo $a->severity; ?>"><?php echo ucfirst($a->severity); ?></span> <strong><?php echo htmlspecialchars($a->allergen); ?></strong></td>
                                <td class="muted"><?php echo htmlspecialchars($a->reaction ?? ''); ?></td>
                                <td class="act">
                                    <?php if ($canEdit): ?>
                                    <form method="POST" action="<?php echo BASE_URL; ?>patient/deleteAllergy/<?php echo $patient->id; ?>/<?php echo $a->id; ?>" onsubmit="return confirm('Remove allergy?')">
                                        <?php echo csrf_field(); ?>
                                        <button type="submit" class="btn-del"><i class="fas fa-trash"></i></button>
                                    </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </table>
                    <?php endif; ?>
                    <?php if ($canEdit): ?>
                    <form method="POST" action="<?php echo BASE_URL; ?>patient/addAllergy/<?php echo $patient->id; ?>" class="ext-form">
                        <?php echo csrf_field(); ?>
                        <input type="text" name="allergen" placeholder="Allergen" required>
                        <input type="text" name="reaction" placeholder="Reaction">
                        <select name="severity">
                            <option value="mild">Mild</option>
                            <option value="moderate" selected>Moderate</option>
                            <option value="severe">Severe</option>
                        </select>
                        <button type="submit" class="btn-add"><i class="fas fa-plus"></i></button>
                    </form>
                    <?php endif; ?>

                    <?php if (!empty($patient->conditions)): ?>
                        <hr class="ext-divider">
                        <table class="kv tight">
                            <?php foreach ($patient->conditions as $c): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($c->condition_name); ?></strong></td>
                                <td class="muted"><?php echo ucfirst($c->status); ?><?php echo $c->diagnosed_at ? ' · since ' . $c->diagnosed_at : ''; ?></td>
                                <td class="act">
                                    <?php if ($canEdit): ?>
                                    <form method="POST" action="<?php echo BASE_URL; ?>patient/deleteCondition/<?php echo $patient->id; ?>/<?php echo $c->id; ?>" onsubmit="return confirm('Remove condition?')">
                                        <?php echo csrf_field(); ?>
                                        <button type="submit" class="btn-del"><i class="fas fa-trash"></i></button>
                                    </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </table>
                    <?php endif; ?>
                    <?php if ($canEdit): ?>
                    <form method="POST" action="<?php echo BASE_URL; ?>patient/addCondition/<?php echo $patient->id; ?>" class="ext-form">
                        <?php echo csrf_field(); ?>
                        <input type="text" name="condition_name" placeholder="Chronic condition" required>
                        <input type="date" name="diagnosed_at">
                        <select name="status"><option value="active">Active</option><option value="resolved">Resolved</option></select>
                        <button type="submit" class="btn-add"><i class="fas fa-plus"></i></button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-history"></i> Visit history</h3>
                    <?php if (Auth::can('create_visit')): ?>
                        <a href="<?php echo BASE_URL; ?>visit/create?patient_id=<?php echo $patient->id; ?>" class="btn-add-small"><i class="fas fa-plus"></i> New visit</a>
                    <?php endif; ?>
                </div>
                <div class="card-body flush">
                    <?php if (empty($patient->visits)): ?>
                        <p class="pv-empty">No previous visits for this patient</p>
                    <?php else: ?>
                        <table class="tbl">
                            <thead>
                                <tr><th>Date</th><th>Type</th><th>Doctor</th><th>Complaint / diagnosis</th><th>Status</th><th></th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($patient->visits as $v): ?>
                                <tr>
                                    <td class="nowrap"><?php echo date('d M Y', strtotime($v->visit_date)); ?></td>
                                    <td><?php echo strtoupper($v->visit_type ?? 'opd'); ?></td>
                                    <td><?php echo htmlspecialchars($v->doctor_name ?? '-'); ?></td>
                                    <td class="muted">
                                        <?php echo htmlspecialchars($v->complaint ?? ''); ?>
                                        <?php echo !empty($v->diagnosis) ? '<br><span class="dx">' . htmlspecialchars($v->diagnosis) . '</span>' : ''; ?>
                                    </td>
                                    <td><span class="badge <?php echo $visitStatusBadge[$v->status] ?? 'badge-info'; ?>"><?php echo ucfirst($v->status ?? '-'); ?></span></td>
                                    <td class="act"><a href="<?php echo BASE_URL; ?>visit/views/<?php echo $v->id; ?>" class="lnk">Open <i class="fas fa-arrow-right"></i></a></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (!empty($patient->prescriptions)): ?>
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-prescription"></i> Latest prescriptions</h3>
                    <?php if (Auth::can('create_prescription')): ?>
                        <a href="<?php echo BASE_URL; ?>prescription/create?patient_id=<?php echo $patient->id; ?>" class="btn-add-small"><i class="fas fa-plus"></i> New</a>
                    <?php endif; ?>
                </div>
                <div class="card-body flush">
                    <table class="tbl">
                        <thead>
                            <tr><th>#</th><th>Date</th><th>Doctor</th><th>Status</th><th></th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($patient->prescriptions as $p): ?>
                            <tr>
                                <td><strong><?php echo $p->id; ?></strong></td>
                                <td class="nowrap"><?php echo date('d M Y', strtotime($p->created_at)); ?></td>
                                <td><?php echo htmlspecialchars($p->doctor_name ?? '-'); ?></td>
                                <td><span class="badge <?php echo $rxBadge[$p->status] ?? 'badge-info'; ?>"><?php echo ucfirst($p->status); ?></span></td>
                                <td class="act"><a href="<?php echo BASE_URL; ?>prescription/views/<?php echo $p->id; ?>" class="lnk">Open <i class="fas fa-arrow-right"></i></a></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.pv { max-width: 1200px; margin: 0 auto; padding: 20px; font-family: 'Segoe UI', Tahoma, sans-serif; }

/* header */
.pv-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 14px; flex-wrap: wrap; margin-bottom: 16px; }
.pv-id h1 { font-size: 22px; font-weight: 800; color: #1e2b37; margin: 0 0 8px; }
.pv-chips { display: flex; gap: 6px; flex-wrap: wrap; }
.chip { background: #eaf2fb; color: #1c5a9e; border-radius: 999px; padding: 3px 11px; font-size: 12px; font-weight: 600; display: inline-flex; align-items: center; gap: 5px; }
.chip.muted-chip { background: #f1f3f5; color: #6c757d; }
.pv-actions { display: flex; gap: 8px; flex-wrap: wrap; }
.pbtn { background: #0066cc; color: #fff; border-radius: 8px; padding: 8px 14px; font-size: 13px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 7px; }
.pbtn:hover { background: #0052a3; color: #fff; }
.pbtn.ghost { background: #e9ecef; color: #495057; }
.pbtn.ghost:hover { background: #dee2e6; color: #212529; }

/* two-column layout */
.pv-cols { display: grid; grid-template-columns: 1fr 1.2fr; gap: 16px; align-items: start; }
@media (max-width: 1000px) { .pv-cols { grid-template-columns: 1fr; } }

/* cards */
.pv .card { background: #fff; border-radius: 10px; box-shadow: 0 1px 4px rgba(0,0,0,.06); margin-bottom: 16px; overflow: hidden; }
.pv .card-header { padding: 10px 16px; border-bottom: 1px solid #eef1f3; display: flex; justify-content: space-between; align-items: center; gap: 10px; }
.pv .card-header h3 { margin: 0; font-size: 14px; font-weight: 700; color: #1e2b37; display: flex; align-items: center; gap: 8px; }
.pv .card-header h3 i { color: #0066cc; }
.pv .card-body.flush { padding: 0; }
.pv .card-body.flush > .ext-form, .pv .card-body.flush > .pv-empty { margin: 10px 16px; }

/* key-value + data tables */
.kv { width: 100%; border-collapse: collapse; font-size: 13px; }
.kv th { text-align: left; color: #6c757d; font-weight: 600; font-size: 12px; padding: 7px 16px 7px 16px; width: 110px; vertical-align: top; border-bottom: 1px solid #f1f3f5; }
.kv td { padding: 7px 16px 7px 0; border-bottom: 1px solid #f1f3f5; vertical-align: top; }
.kv.tight th, .kv.tight td { padding: 6px 10px 6px 16px; }
.kv tr:last-child th, .kv tr:last-child td, .kv.tight tr:last-child td { border-bottom: none; }
.kv .act { width: 40px; text-align: right; padding-right: 12px; }
.kv .act form { margin: 0; }

.tbl { width: 100%; border-collapse: collapse; font-size: 13px; }
.tbl th { text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: .4px; color: #6c757d; padding: 8px 12px; border-bottom: 1px solid #e9ecef; background: #f8f9fa; }
.tbl td { padding: 7px 12px; border-bottom: 1px solid #f1f3f5; vertical-align: top; }
.tbl tr:last-child td { border-bottom: none; }
.tbl .nowrap { white-space: nowrap; }
.tbl .act { text-align: right; white-space: nowrap; }
.tbl .dx { color: #0066cc; font-size: 12px; }
.lnk { color: #0066cc; text-decoration: none; font-size: 12px; font-weight: 600; white-space: nowrap; }
.lnk:hover { text-decoration: underline; }

/* inline add forms */
.ext-form { display: flex; gap: 6px; flex-wrap: wrap; align-items: center; padding: 8px 0 2px; }
.ext-form input[type=text], .ext-form input[type=date], .ext-form select, .ext-form input[type=file] {
    padding: 5px 8px; border: 1px solid #ced4da; border-radius: 6px; font-size: 12px; max-width: 150px;
}
.ext-form .chk { font-size: 12px; color: #495057; }
.btn-add { padding: 5px 10px; background: #0066cc; color: #fff; border: none; border-radius: 6px; cursor: pointer; font-size: 12px; }
.btn-del { padding: 3px 7px; background: #f8d7da; color: #721c24; border: none; border-radius: 5px; cursor: pointer; font-size: 11px; }
.btn-add-small { padding: 4px 10px; background: #0066cc; color: #fff; border-radius: 6px; text-decoration: none; font-size: 12px; white-space: nowrap; }
.btn-add-small:hover { background: #0052a3; color: #fff; }

/* badges */
.mini-badge { display: inline-block; font-size: 10px; padding: 1px 6px; border-radius: 8px; background: #e9ecef; color: #495057; margin-left: 4px; }
.mini-badge.on { background: #d4edda; color: #155724; }
.mini-badge.off { background: #f8d7da; color: #721c24; }
.sev { display: inline-block; font-size: 10px; padding: 1px 7px; border-radius: 8px; margin-right: 4px; }
.sev-severe { background: #dc3545; color: #fff; }
.sev-moderate { background: #ffc107; color: #212529; }
.sev-mild { background: #d4edda; color: #155724; }
.badge { display: inline-block; padding: 2px 9px; border-radius: 999px; font-size: 11px; font-weight: 600; }
.badge-warning { background: #ffc107; color: #212529; }
.badge-success { background: #28a745; color: #fff; }
.badge-danger { background: #dc3545; color: #fff; }
.badge-info { background: #17a2b8; color: #fff; }
.badge-primary { background: #0066cc; color: #fff; }

.ext-divider { border: none; border-top: 1px solid #e9ecef; margin: 8px 16px; }
.pv-empty { color: #6c757d; font-size: 13px; }
.muted { color: #6c757d; font-size: 12px; }
</style>
