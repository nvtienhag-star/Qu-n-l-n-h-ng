<?php /* Dùng chung cho add.php và edit.php. Cần: $don, $errors, $tieuDe */ ?>
<form method="post" class="panel form-panel">
    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
    <div class="form-section-title"><span>01</span><div><strong>Thông tin đơn hàng</strong><small>Các trường có dấu * là bắt buộc</small></div></div>
    <div class="grid">
        <?php
        $fields = [
            'ma_don'    => ['Mã đơn', 'text'],
            'ten_khach' => ['Tên khách hàng', 'text'],
            'sdt'       => ['Số điện thoại', 'text'],
            'san_pham'  => ['Sản phẩm', 'text'],
            'so_luong'  => ['Số lượng', 'number'],
            'don_gia'   => ['Đơn giá (đ)', 'number'],
        ];
        foreach ($fields as $name => [$label, $type]): ?>
            <label>
                <span><?= $label ?> <i>*</i></span>
                <input type="<?= $type ?>" name="<?= $name ?>" value="<?= e($don[$name]) ?>" <?= in_array($name, ['so_luong', 'don_gia'], true) ? 'min="' . ($name === 'so_luong' ? '1' : '0') . '"' : '' ?> <?= $name === 'so_luong' ? 'step="1"' : '' ?> required>
                <?php if (isset($errors[$name])): ?><small class="err"><?= e($errors[$name]) ?></small><?php endif; ?>
            </label>
        <?php endforeach; ?>
        <label>
            <span>Trạng thái</span>
            <select name="trang_thai" required>
                <?php foreach ($TRANG_THAI as $k => $v): ?>
                    <option value="<?= $k ?>" <?= $don['trang_thai'] === $k ? 'selected' : '' ?>><?= $v ?></option>
                <?php endforeach; ?>
            </select>
        </label>
    </div>
    <div class="form-section-title"><span>02</span><div><strong>Giao hàng và ghi chú</strong><small>Thông tin nhận hàng của khách</small></div></div>
    <label class="field-label">
        <span>Địa chỉ giao hàng <i>*</i></span>
        <input type="text" name="dia_chi" value="<?= e($don['dia_chi']) ?>" required>
        <?php if (isset($errors['dia_chi'])): ?><small class="err"><?= e($errors['dia_chi']) ?></small><?php endif; ?>
    </label>
    <label class="field-label">
        <span>Ghi chú</span>
        <textarea name="ghi_chu" rows="3"><?= e($don['ghi_chu']) ?></textarea>
    </label>
    <div class="actions">
        <button type="submit" class="btn btn-primary">Lưu đơn hàng</button>
        <a href="orders.php" class="btn btn-light">Hủy</a>
    </div>
</form>
