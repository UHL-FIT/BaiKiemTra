<?php // Dùng chung khi đặt phòng và khi điều chỉnh nhóm trước thanh toán. ?>
<div class="occupancy">
  <div><label for="occupants">Số người ở</label><small>Tính cả bạn · <?= $room['tenant_count'] ? 'Còn '.$slots.' chỗ' : 'Tối đa '.$slots.' người' ?></small></div>
  <div class="stepper">
    <button type="button" id="less" aria-label="Giảm số người"><?= icon('minus',18) ?></button>
    <input type="number" min="1" max="<?= $slots ?>" required step="1" name="occupant_count" id="occupants" value="<?= $count ?>">
    <button type="button" id="more" aria-label="Thêm người ở"><?= icon('plus',18) ?></button>
  </div>
</div>
<div class="rent-estimate" aria-live="polite">
  <span><?= icon('users') ?> Tiền thuê mỗi người</span>
  <strong id="rentPerPerson"><?= e(split_range($monthly, $count)) ?></strong>
</div>
<div class="cost-line">Tiền cọc (1 tháng)<b><?= e(format_price($monthly)) ?></b></div>
<div class="cost-line">Tiền nhà tháng đầu<b><?= e(format_price($total - $monthly)) ?></b></div>
<div class="cost-line total">Tổng trả trước<b><?= e(format_price($total)) ?></b></div>
<div class="cost-line per-person" aria-live="polite">Mỗi người trả trước<b id="payPerPerson"><?= e(split_range($total, $count)) ?></b></div>
<p class="form-hint" id="rounding" hidden>Tiền lẻ được phân bổ để tổng các phần khớp với tổng tiền phòng.</p>
<?php if ($show_names): ?>
  <div id="roommates" class="form-group" <?= $count === 1 ? 'hidden' : '' ?>>
    <label>Tên người ở cùng (tùy chọn)</label>
    <div id="names">
      <?php for ($i = 2; $i <= $count; $i++): ?>
        <input name="roommates[<?= $i ?>]" aria-label="Họ tên người thứ <?= $i ?>" placeholder="Họ tên người thứ <?= $i ?>" maxlength="100" value="<?= e($shares[$i]['full_name'] ?? '') ?>">
      <?php endfor; ?>
    </div>
  </div>
<?php endif; ?>
