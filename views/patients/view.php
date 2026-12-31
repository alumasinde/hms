<!-- views/patient/view.php -->
<div class="patient-view-container">
    <!-- Page header -->
    <div class="page-header">
        <div>
            <h1>Patient details</h1>
            <p class="subtitle">View patient details <?php echo htmlspecialchars($patient->name); ?></p>
        </div>

        <div class="header-actions">
            <div class="header-date">
                <i class="fas fa-calendar-alt"></i>
                <span><?php echo date('Y-m-d'); ?></span>
            </div>

            <div class="action-buttons-group">
                <a href="<?php echo BASE_URL; ?>patient/list" class="btn-back">
                    <i class="fas fa-arrow-right"></i> Back
                </a>

                <?php if (Auth::hasAnyRole([ROLE_ADMIN, ROLE_DOCTOR])): ?>
                    <a href="<?php echo BASE_URL; ?>patient/edit/<?php echo $patient->id; ?>" class="btn-edit">
                        <i class="fas fa-edit"></i> Edit
                    </a>
                <?php endif; ?>

                <?php if (Auth::has_Role(ROLE_DOCTOR)): ?>
                    <a href="<?php echo BASE_URL; ?>prescription/create?patient_id=<?php echo $patient->id; ?>" class="btn-prescription">
                        <i class="fas fa-prescription"></i> Create prescription
                    </a>
                <?php endif; ?>
                <?php if (Auth::has_Role(ROLE_DOCTOR)): ?>
                    <a href="<?php echo BASE_URL; ?>visit/create?patient_id=<?php echo $patient->id; ?>" class="btn-visit">
                        <i class="fas fa-notes-medical"></i> Record visit
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Patient stats cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon blue">
                <i class="fas fa-calendar-check"></i>
            </div>
            <div class="stat-details">
                <h3><?php echo $patient->visits_count ?? 0; ?></h3>
                <p>Visit count</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon green">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-details">
                <h3><?php echo $patient->last_visit ? time_elapsed_string($patient->last_visit) : '-'; ?></h3>
                <p>Last visit</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon orange">
                <i class="fas fa-calendar-plus"></i>
            </div>
            <div class="stat-details">
                <h3><?php echo date('Y-m-d', strtotime($patient->created_at)); ?></h3>
                <p>Registration date</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon purple">
                <i class="fas fa-<?php echo $patient->gender == 'male' ? 'mars' : 'venus'; ?>"></i>
            </div>
            <div class="stat-details">
                <h3><?php echo $patient->gender == 'male' ? 'Male' : ($patient->gender == 'female' ? 'Female' : '-'); ?></h3>
                <p>Gender</p>
            </div>
        </div>
    </div>

    <!-- Patient info card -->
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-user-circle"></i> Personal information</h3>
        </div>
        <div class="card-body">
            <div class="info-grid">
                <!-- Name -->
                <div class="info-item">
                    <div class="info-label">
                        <i class="fas fa-user"></i>
                        <span>Full name</span>
                    </div>
                    <div class="info-value"><?php echo htmlspecialchars($patient->name); ?></div>
                </div>

                <!-- Patient number -->
                <div class="info-item">
                    <div class="info-label">
                        <i class="fas fa-hashtag"></i>
                        <span>Patient no.</span>
                    </div>
                    <div class="info-value"><?php echo htmlspecialchars($patient->patient_no ?? '-'); ?></div>
                </div>

                <!-- ID number -->
                <div class="info-item">
                    <div class="info-label">
                        <i class="fas fa-id-card"></i>
                        <span>ID number</span>
                    </div>
                    <div class="info-value"><?php echo htmlspecialchars($patient->national_id ?? '-'); ?></div>
                </div>

                <!-- Date of birth -->
                <div class="info-item">
                    <div class="info-label">
                        <i class="fas fa-birthday-cake"></i>
                        <span>Date of birth</span>
                    </div>
                    <div class="info-value">
                        <?php
                        if ($patient->birth_date) {
                            $birthDate = new DateTime($patient->birth_date);
                            $today = new DateTime();
                            $age = $birthDate->diff($today)->y;
                            echo date('Y-m-d', strtotime($patient->birth_date)) . " (Age: $age years)";
                        } else {
                            echo '-';
                        }
                        ?>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-label">
                        <i class="fas fa-birthday-cake"></i>
                        <span> Blood type </span>
                    </div>
                    <div class="info-value">
                        <?php
                        $bloodTypes = [
                            'A+' => 'A+',
                            'A-' => 'A-',
                            'B+' => 'B+',
                            'B-' => 'B-',
                            'AB+' => 'AB+',
                            'AB-' => 'AB-',
                            'O+' => 'O+',
                            'O-' => 'O-'
                        ];
                        echo $bloodTypes[$patient->blood_type] ?? '-';
                        ?>
                    </div>
                </div>

                <!-- Phone -->
                <div class="info-item">
                    <div class="info-label">
                        <i class="fas fa-phone"></i>
                        <span>Phone number</span>
                    </div>
                    <div class="info-value">
                        <?php if ($patient->phone): ?>
                            <a href="tel:<?php echo $patient->phone; ?>" class="phone-link">
                                <?php echo $patient->phone; ?>
                            </a>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Email (if available) -->
                <?php if (isset($patient->email)): ?>
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fas fa-envelope"></i>
                            <span>Email</span>
                        </div>
                        <div class="info-value">
                            <a href="mailto:<?php echo $patient->email; ?>"><?php echo $patient->email; ?></a>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Address (if available) -->
                <?php if (isset($patient->address)): ?>
                    <div class="info-item full-width">
                        <div class="info-label">
                            <i class="fas fa-map-marker-alt"></i>
                            <span>Address</span>
                        </div>
                        <div class="info-value">
                            <?php echo htmlspecialchars($patient->address); ?>
                            <?php if (!empty($patient->sub_county) || !empty($patient->county)): ?>
                                <br><small style="color:#6c757d;">
                                    <?php echo htmlspecialchars(trim(($patient->sub_county ? $patient->sub_county . ', ' : '') . ($patient->county ?? ''))); ?>
                                </small>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Extended record: kin, allergies, conditions, insurance, documents -->
    <div class="ext-grid">

        <!-- Next of kin -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-users"></i> Next of kin</h3>
            </div>
            <div class="card-body">
                <?php if (empty($patient->kin)): ?>
                    <p class="ext-empty">No emergency contacts recorded</p>
                <?php else: ?>
                    <ul class="ext-list">
                        <?php foreach ($patient->kin as $kin): ?>
                            <li>
                                <div>
                                    <strong><?php echo htmlspecialchars($kin->name); ?></strong>
                                    <?php echo $kin->is_primary ? '<span class="mini-badge">primary</span>' : ''; ?><br>
                                    <small><?php echo htmlspecialchars($kin->relationship); ?> · <?php echo htmlspecialchars($kin->phone); ?></small>
                                </div>
                                <?php if (Auth::hasAnyRole([ROLE_ADMIN, ROLE_DOCTOR, ROLE_NURSE])): ?>
                                    <form method="POST" action="<?php echo BASE_URL; ?>patient/deleteKin/<?php echo $patient->id; ?>/<?php echo $kin->id; ?>" onsubmit="return confirm('Remove contact?')">
                                        <?php echo csrf_field(); ?>
                                        <button type="submit" class="btn-del"><i class="fas fa-trash"></i></button>
                                    </form>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <?php if (Auth::hasAnyRole([ROLE_ADMIN, ROLE_DOCTOR, ROLE_NURSE])): ?>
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

        <!-- Allergies & conditions -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-exclamation-triangle"></i> Allergies &amp; conditions</h3>
            </div>
            <div class="card-body">
                <?php if (!empty($patient->allergies)): ?>
                    <ul class="ext-list">
                        <?php foreach ($patient->allergies as $a): ?>
                            <li>
                                <div>
                                    <span class="sev sev-<?php echo $a->severity; ?>"><?php echo ucfirst($a->severity); ?></span>
                                    <strong><?php echo htmlspecialchars($a->allergen); ?></strong>
                                    <?php if ($a->reaction): ?><br><small><?php echo htmlspecialchars($a->reaction); ?></small><?php endif; ?>
                                </div>
                                <?php if (Auth::hasAnyRole([ROLE_ADMIN, ROLE_DOCTOR, ROLE_NURSE])): ?>
                                    <form method="POST" action="<?php echo BASE_URL; ?>patient/deleteAllergy/<?php echo $patient->id; ?>/<?php echo $a->id; ?>" onsubmit="return confirm('Remove allergy?')">
                                        <?php echo csrf_field(); ?>
                                        <button type="submit" class="btn-del"><i class="fas fa-trash"></i></button>
                                    </form>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <?php if (Auth::hasAnyRole([ROLE_ADMIN, ROLE_DOCTOR, ROLE_NURSE])): ?>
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

                <hr class="ext-divider">

                <?php if (!empty($patient->conditions)): ?>
                    <ul class="ext-list">
                        <?php foreach ($patient->conditions as $c): ?>
                            <li>
                                <div>
                                    <strong><?php echo htmlspecialchars($c->condition_name); ?></strong>
                                    <small class="muted"> · <?php echo ucfirst($c->status); ?><?php echo $c->diagnosed_at ? ' · since ' . $c->diagnosed_at : ''; ?></small>
                                </div>
                                <?php if (Auth::hasAnyRole([ROLE_ADMIN, ROLE_DOCTOR, ROLE_NURSE])): ?>
                                    <form method="POST" action="<?php echo BASE_URL; ?>patient/deleteCondition/<?php echo $patient->id; ?>/<?php echo $c->id; ?>" onsubmit="return confirm('Remove condition?')">
                                        <?php echo csrf_field(); ?>
                                        <button type="submit" class="btn-del"><i class="fas fa-trash"></i></button>
                                    </form>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <?php if (Auth::hasAnyRole([ROLE_ADMIN, ROLE_DOCTOR, ROLE_NURSE])): ?>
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

        <!-- Insurance -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-id-card"></i> Insurance</h3>
                <?php if (Auth::hasAnyRole([ROLE_ADMIN, ROLE_CASHIER, ROLE_SECRETARY])): ?>
                    <a href="<?php echo BASE_URL; ?>insurance/assign?patient_id=<?php echo $patient->id; ?>" class="btn-add-small"><i class="fas fa-plus"></i> Assign</a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if (empty($patient->insurance)): ?>
                    <p class="ext-empty">Cash / self-pay patient</p>
                <?php else: ?>
                    <ul class="ext-list">
                        <?php foreach ($patient->insurance as $pi): ?>
                            <li>
                                <div>
                                    <strong><?php echo htmlspecialchars($pi->insurer_name); ?></strong>
                                    <?php echo $pi->is_active ? '<span class="mini-badge on">active</span>' : '<span class="mini-badge off">inactive</span>'; ?><br>
                                    <small>
                                        <?php echo strtoupper($pi->payer_type); ?> · <?php echo htmlspecialchars($pi->member_no); ?>
                                        <?php echo $pi->policy_name ? ' · ' . htmlspecialchars($pi->policy_name) : ''; ?>
                                        <?php echo $pi->valid_to ? ' · until ' . $pi->valid_to : ''; ?>
                                    </small>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

        <!-- Documents -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-folder-open"></i> Documents</h3>
            </div>
            <div class="card-body">
                <?php if (empty($patient->documents)): ?>
                    <p class="ext-empty">No documents uploaded</p>
                <?php else: ?>
                    <ul class="ext-list">
                        <?php foreach ($patient->documents as $doc): ?>
                            <li>
                                <div>
                                    <a href="<?php echo BASE_URL; ?>patient/document/<?php echo $doc->id; ?>" target="_blank">
                                        <i class="fas fa-file"></i> <?php echo htmlspecialchars($doc->title); ?>
                                    </a><br>
                                    <small><?php echo str_replace('-', ' ', ucfirst($doc->doc_type)); ?> · <?php echo date('d M Y', strtotime($doc->created_at)); ?></small>
                                </div>
                                <?php if (Auth::hasAnyRole([ROLE_ADMIN, ROLE_DOCTOR, ROLE_NURSE])): ?>
                                    <form method="POST" action="<?php echo BASE_URL; ?>patient/deleteDocument/<?php echo $patient->id; ?>/<?php echo $doc->id; ?>" onsubmit="return confirm('Delete document?')">
                                        <?php echo csrf_field(); ?>
                                        <button type="submit" class="btn-del"><i class="fas fa-trash"></i></button>
                                    </form>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <?php if (Auth::hasAnyRole([ROLE_ADMIN, ROLE_DOCTOR, ROLE_NURSE])): ?>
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
    <!-- Previous visits -->
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-history"></i> Visit history</h3>
            <?php if (Auth::has_Role(ROLE_DOCTOR)): ?>
                <a href="<?php echo BASE_URL; ?>visit/create?patient_id=<?php echo $patient->id; ?>" class="btn-add-small">
                    <i class="fas fa-plus"></i> New visit
                </a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <?php if (empty($patient->visits)): ?>
                <div class="empty-state">
                    <i class="fas fa-calendar-times"></i>
                    <p>No previous visits for this patient</p>
                </div>
            <?php else: ?>
                <div class="visits-timeline">
                    <?php foreach ($patient->visits as $visit): ?>
                        <div class="visit-item">
                            <div class="visit-date">
                                <span class="day"><?php echo date('d', strtotime($visit->visit_date)); ?></span>
                                <span class="month"><?php echo date('M', strtotime($visit->visit_date)); ?></span>
                                <span class="year"><?php echo date('Y', strtotime($visit->visit_date)); ?></span>
                            </div>
                            <div class="visit-content">
                                <h4>Visit No. <?php echo $visit->id; ?></h4>
                                <p class="visit-doctor">
                                    <i class="fas fa-user-md"></i> Dr. <?php echo htmlspecialchars($visit->doctor_name ?? 'Not specified'); ?>
                                </p>
                                <?php if (!empty($visit->complaint)): ?>
                                    <p class="visit-complaint">
                                        <i class="fas fa-head-side-cough"></i> <?php echo htmlspecialchars($visit->complaint); ?>
                                    </p>
                                <?php endif; ?>
                                <?php if (!empty($visit->diagnosis)): ?>
                                    <p class="visit-diagnosis">
                                        <i class="fas fa-stethoscope"></i> <?php echo htmlspecialchars($visit->diagnosis); ?>
                                    </p>
                                <?php endif; ?>
                                <a href="<?php echo BASE_URL; ?>visit/views/<?php echo $visit->id; ?>" class="btn-view-small">
                                    View details <i class="fas fa-arrow-left"></i>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>


    <!-- Previous prescriptions -->
    <?php if (!empty($patient->prescriptions)): ?>
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-prescription"></i> Latest prescriptions</h3>
                <?php if (Auth::has_Role(ROLE_DOCTOR)): ?>
                    <a href="<?php echo BASE_URL; ?>prescription/create?patient_id=<?php echo $patient->id; ?>" class="btn-add-small">
                        <i class="fas fa-plus"></i> New prescription
                    </a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <div class="prescriptions-mini-list">
                    <?php foreach ($patient->prescriptions as $presc): ?>
                        <div class="prescription-mini-item">
                            <div class="prescription-mini-header">
                                <span class="prescription-mini-id">Prescription #<?php echo $presc->id; ?></span>
                                <span class="prescription-mini-date"><?php echo date('Y-m-d', strtotime($presc->created_at)); ?></span>
                            </div>
                            <div class="prescription-mini-body">
                                <span class="badge badge-<?php echo $presc->status == 'dispensed' ? 'success' : 'warning'; ?>">
                                    <?php echo $presc->status == 'dispensed' ? 'Dispensed' : 'Pending'; ?>
                                </span>
                                <span class="prescription-mini-doctor">
                                    <i class="fas fa-user-md"></i> Dr. <?php echo htmlspecialchars($presc->doctor_name ?? 'Not specified'); ?>
                                </span>
                            </div>
                            <div class="prescription-mini-footer">
                                <a href="<?php echo BASE_URL; ?>prescription/views/<?php echo $presc->id; ?>" class="btn-view-mini">
                                    View <i class="fas fa-arrow-left"></i>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <style>
        /* ===== Extended patient record ===== */
        .ext-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }
        .ext-empty {
            color: #6c757d;
            font-size: 13px;
            margin: 0 0 10px;
        }
        .ext-list {
            list-style: none;
            margin: 0 0 12px;
            padding: 0;
        }
        .ext-list li {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid #f1f3f5;
            font-size: 14px;
        }
        .ext-list li form { margin: 0; }
        .ext-form {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
            align-items: center;
            border-top: 1px solid #e9ecef;
            padding-top: 10px;
        }
        .ext-form input[type=text], .ext-form input[type=date], .ext-form select, .ext-form input[type=file] {
            padding: 6px 9px;
            border: 1px solid #ced4da;
            border-radius: 6px;
            font-size: 13px;
            max-width: 160px;
        }
        .ext-form .chk { font-size: 12px; color: #495057; }
        .btn-add {
            padding: 6px 12px;
            background: #0066cc;
            color: #fff;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }
        .btn-del {
            padding: 4px 8px;
            background: #f8d7da;
            color: #721c24;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
        }
        .btn-add-small {
            padding: 5px 10px;
            background: #0066cc;
            color: #fff;
            border-radius: 6px;
            text-decoration: none;
            font-size: 12px;
        }
        .mini-badge {
            display: inline-block;
            font-size: 10px;
            padding: 1px 6px;
            border-radius: 8px;
            background: #e9ecef;
            color: #495057;
            margin-left: 4px;
        }
        .mini-badge.on { background: #d4edda; color: #155724; }
        .mini-badge.off { background: #f8d7da; color: #721c24; }
        .sev {
            display: inline-block;
            font-size: 10px;
            padding: 1px 7px;
            border-radius: 8px;
            margin-right: 5px;
        }
        .sev-severe { background: #dc3545; color: #fff; }
        .sev-moderate { background: #ffc107; color: #212529; }
        .sev-mild { background: #d4edda; color: #155724; }
        .ext-divider { border: none; border-top: 1px solid #e9ecef; margin: 12px 0; }
        .muted { color: #6c757d; }
        @media (max-width: 900px) { .ext-grid { grid-template-columns: 1fr; } }

        /* ===== Compact visit list ===== */
        .visits-timeline {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .visit-item {
            display: flex;
            gap: 20px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
            transition: all 0.3s;
        }

        .visit-item:hover {
            background: #e9ecef;
            transform: translateX(-5px);
        }

        .visit-date {
            min-width: 80px;
            text-align: center;
            background: white;
            padding: 10px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .visit-date .day {
            display: block;
            font-size: 24px;
            font-weight: 700;
            color: #0066cc;
            line-height: 1;
        }

        .visit-date .month {
            display: block;
            font-size: 14px;
            color: #6c757d;
        }

        .visit-date .year {
            display: block;
            font-size: 12px;
            color: #999;
        }

        .visit-content {
            flex: 1;
        }

        .visit-content h4 {
            margin: 0 0 8px 0;
            color: #1e2b37;
            font-size: 16px;
        }

        .visit-doctor {
            color: #6c757d;
            font-size: 14px;
            margin-bottom: 5px;
        }

        .visit-doctor i {
            color: #0066cc;
        }

        .visit-complaint,
        .visit-diagnosis {
            color: #1e2b37;
            font-size: 14px;
            margin-bottom: 5px;
            padding: 5px;
            background: white;
            border-radius: 6px;
        }

        .visit-complaint i,
        .visit-diagnosis i {
            color: #0066cc;
            margin-left: 5px;
        }

        .btn-view-small {
            color: #0066cc;
            text-decoration: none;
            font-size: 13px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .btn-view-small:hover {
            text-decoration: underline;
        }

        /* ===== Compact prescription list ===== */
        .prescriptions-mini-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 15px;
        }

        .prescription-mini-item {
            background: #f8f9fa;
            border-radius: 10px;
            overflow: hidden;
            border-left: 4px solid #0066cc;
            transition: all 0.3s;
        }

        .prescription-mini-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .prescription-mini-header {
            padding: 10px 12px;
            background: white;
            border-bottom: 1px solid #dee2e6;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .prescription-mini-id {
            font-weight: 600;
            color: #0066cc;
            font-size: 13px;
        }

        .prescription-mini-date {
            color: #6c757d;
            font-size: 11px;
        }

        .prescription-mini-body {
            padding: 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .prescription-mini-doctor {
            color: #6c757d;
            font-size: 12px;
        }

        .prescription-mini-doctor i {
            color: #0066cc;
        }

        .prescription-mini-footer {
            padding: 10px 12px;
            border-top: 1px solid #dee2e6;
            text-align: left;
        }

        .btn-view-mini {
            color: #0066cc;
            text-decoration: none;
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .btn-view-mini:hover {
            text-decoration: underline;
        }

        .btn-add-small {
            background: #0066cc;
            color: white;
            padding: 6px 12px;
            border-radius: 6px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 13px;
            transition: all 0.3s;
        }

        .btn-add-small:hover {
            background: #0052a3;
        }

        /* ===== General styles ===== */
        .patient-view-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 25px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8f9fa;
        }

        /* ===== Page header ===== */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .page-header h1 {
            font-size: 28px;
            font-weight: 800;
            color: #1e2b37;
            margin: 0 0 5px 0;
        }

        .page-header .subtitle {
            color: #6c757d;
            font-size: 14px;
            margin: 0;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        .header-date {
            background: white;
            padding: 10px 20px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .header-date i {
            color: #0066cc;
        }

        .action-buttons-group {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        /* ===== Action buttons ===== */
        .btn-back {
            background: #6c757d;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
            transition: all 0.3s;
        }

        .btn-back:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }

        .btn-edit {
            background: #ffc107;
            color: #1e2b37;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
            transition: all 0.3s;
        }

        .btn-edit:hover {
            background: #e0a800;
            transform: translateY(-2px);
        }

        .btn-prescription {
            background: #28a745;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
            transition: all 0.3s;
        }

        .btn-prescription:hover {
            background: #218838;
            transform: translateY(-2px);
        }

        .btn-add-small {
            background: #0066cc;
            color: white;
            padding: 8px 16px;
            border-radius: 6px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 14px;
            transition: all 0.3s;
        }

        .btn-add-small:hover {
            background: #0052a3;
        }

        /* ===== Stats cards ===== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .stat-icon.blue {
            background: #e3f2fd;
            color: #0066cc;
        }

        .stat-icon.green {
            background: #e8f5e9;
            color: #28a745;
        }

        .stat-icon.orange {
            background: #fff3e0;
            color: #fd7e14;
        }

        .stat-icon.purple {
            background: #f3e5f5;
            color: #6f42c1;
        }

        .stat-icon i {
            font-size: 24px;
        }

        .stat-details h3 {
            font-size: 28px;
            margin: 0;
            color: #1e2b37;
            font-weight: 700;
        }

        .stat-details p {
            margin: 5px 0 0;
            color: #6c757d;
            font-size: 14px;
        }

        /* ===== Main card ===== */
        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            margin-bottom: 25px;
            overflow: hidden;
        }

        .card-header {
            padding: 18px 25px;
            border-bottom: 1px solid #e9ecef;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            background: white;
        }

        .card-header h3 {
            margin: 0;
            color: #1e2b37;
            font-size: 18px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-header h3 i {
            color: #0066cc;
        }

        .card-body {
            padding: 25px;
        }

        /* ===== Info grid ===== */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }

        .info-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            transition: all 0.3s;
        }

        .info-item.full-width {
            grid-column: 1 / -1;
        }

        .info-item:hover {
            background: #e9ecef;
        }

        .info-label {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #6c757d;
            font-size: 13px;
            margin-bottom: 8px;
        }

        .info-label i {
            color: #0066cc;
            width: 16px;
        }

        .info-value {
            color: #1e2b37;
            font-size: 16px;
            font-weight: 500;
            padding-left: 24px;
        }

        .phone-link {
            color: #0066cc;
            text-decoration: none;
        }

        .phone-link:hover {
            text-decoration: underline;
        }

        /* ===== Visit history ===== */
        .visits-timeline {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .visit-item {
            display: flex;
            gap: 20px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
            transition: all 0.3s;
        }

        .visit-item:hover {
            background: #e9ecef;
            transform: translateX(-5px);
        }

        .visit-date {
            min-width: 80px;
            text-align: center;
            background: white;
            padding: 10px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .visit-date .day {
            display: block;
            font-size: 24px;
            font-weight: 700;
            color: #0066cc;
            line-height: 1;
        }

        .visit-date .month {
            display: block;
            font-size: 14px;
            color: #6c757d;
        }

        .visit-date .year {
            display: block;
            font-size: 12px;
            color: #999;
        }

        .visit-content {
            flex: 1;
        }

        .visit-content h4 {
            margin: 0 0 8px 0;
            color: #1e2b37;
            font-size: 16px;
        }

        .visit-doctor {
            color: #6c757d;
            font-size: 14px;
            margin-bottom: 5px;
        }

        .visit-doctor i {
            color: #0066cc;
        }

        .visit-diagnosis {
            color: #1e2b37;
            font-size: 14px;
            margin-bottom: 10px;
            padding: 8px;
            background: white;
            border-radius: 6px;
        }

        .btn-view-small {
            color: #0066cc;
            text-decoration: none;
            font-size: 13px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .btn-view-small:hover {
            text-decoration: underline;
        }

        /* ===== Previous prescriptions ===== */
        .prescriptions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 15px;
        }

        .prescription-card {
            background: #f8f9fa;
            border-radius: 10px;
            overflow: hidden;
            transition: all 0.3s;
            border-left: 4px solid #0066cc;
        }

        .prescription-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .prescription-header {
            padding: 15px;
            background: white;
            border-bottom: 1px solid #dee2e6;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .prescription-id {
            font-weight: 600;
            color: #0066cc;
        }

        .prescription-date {
            color: #6c757d;
            font-size: 12px;
        }

        .prescription-body {
            padding: 15px;
        }

        .prescription-doctor {
            margin: 0 0 10px 0;
            color: #1e2b37;
            font-size: 14px;
        }

        .prescription-doctor i {
            color: #0066cc;
        }

        .prescription-footer {
            padding: 15px;
            border-top: 1px solid #dee2e6;
            text-align: left;
        }

        .btn-view {
            color: #0066cc;
            text-decoration: none;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .btn-view:hover {
            text-decoration: underline;
        }

        /* ===== Badges ===== */
        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
        }

        .badge-success {
            background: #d4edda;
            color: #155724;
        }

        .badge-warning {
            background: #fff3cd;
            color: #856404;
        }

        /* ===== Empty state ===== */
        .empty-state {
            text-align: center;
            padding: 50px 20px;
            color: #6c757d;
        }

        .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.3;
        }

        .empty-state p {
            margin: 0;
            font-size: 16px;
        }

        /* ===== Responsive design ===== */
        @media (max-width: 768px) {
            .patient-view-container {
                padding: 15px;
            }

            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .header-actions {
                width: 100%;
                flex-direction: column;
                align-items: stretch;
            }

            .action-buttons-group {
                flex-direction: column;
            }

            .btn-back,
            .btn-edit,
            .btn-prescription {
                width: 100%;
                justify-content: center;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .visit-item {
                flex-direction: column;
                gap: 10px;
            }

            .visit-date {
                align-self: flex-start;
            }

            .prescriptions-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 480px) {
            .card-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .info-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>