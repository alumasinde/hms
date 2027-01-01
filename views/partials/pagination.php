<?php // expects $pager = ['page','per','total','pages'] in scope ?>
<?php if (!empty($pager) && $pager['pages'] > 1): ?>
    <?php
        // Keep every query param (incl. 'url', which carries the route)
        $qs = $_GET;
        unset($qs['page']);
        $mk = function ($p) use ($qs) {
            $q = array_merge($qs, ['page' => $p]);
            return '?' . http_build_query($q);
        };
        $from = ($pager['page'] - 1) * $pager['per'] + 1;
        $to = min($pager['total'], $pager['page'] * $pager['per']);
    ?>
    <div class="pagination-bar">
        <span class="pg-info">Showing <?php echo $from; ?>-<?php echo $to; ?> of <?php echo $pager['total']; ?></span>
        <span class="pg-links">
            <?php if ($pager['page'] > 1): ?>
                <a class="pg-btn" href="<?php echo $mk($pager['page'] - 1); ?>">&laquo; Prev</a>
            <?php endif; ?>
            <?php
                $start = max(1, min($pager['page'] - 2, $pager['pages'] - 4));
                $end = min($pager['pages'], $start + 4);
                for ($p = $start; $p <= $end; $p++):
            ?>
                <?php if ($p === $pager['page']): ?>
                    <span class="pg-btn active"><?php echo $p; ?></span>
                <?php else: ?>
                    <a class="pg-btn" href="<?php echo $mk($p); ?>"><?php echo $p; ?></a>
                <?php endif; ?>
            <?php endfor; ?>
            <?php if ($pager['page'] < $pager['pages']): ?>
                <a class="pg-btn" href="<?php echo $mk($pager['page'] + 1); ?>">Next &raquo;</a>
            <?php endif; ?>
        </span>
    </div>
    <style>
    .pagination-bar { display: flex; justify-content: space-between; align-items: center; padding: 12px 16px; border-top: 1px solid #e9ecef; }
    .pg-info { color: #6c757d; font-size: 13px; }
    .pg-btn { display: inline-block; padding: 5px 11px; margin-left: 4px; border: 1px solid #ced4da; border-radius: 6px; color: #0066cc; text-decoration: none; font-size: 13px; }
    .pg-btn.active { background: #0066cc; color: #fff; border-color: #0066cc; }
    </style>
<?php endif; ?>
