<?php
function renderPartnerTable(array $data, string $loai): void
{
    $partnerType = ($loai === 'KH') ? 'Khách hàng' : 'Nhà cung Cấp';
    if (empty($data)) {
        echo '<div class="alert alert-info">Chưa có ' . $partnerType . ' nào trong hệ thống.</div>';
        return;
    }
?>
<div class="table-responsive">
    <table class="table table-bordered table-hover align-middle">
        <thead class="table-light">
            <tr>
                <th>Mã ĐT</th>
                <th class="partner-name">Tên Đối Tác</th>
                <th>Địa chỉ</th>
                <th class="partner-phone">SĐT</th>
                <th>Email</th>
                <th class="text-center">Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($data as $row): ?>
            <tr id="partner-row-<?= htmlspecialchars($row['MaDT']) ?>">
                <td><?= htmlspecialchars($row['MaDT']) ?></td>
                <td class="partner-name"><?= htmlspecialchars($row['TenDT']) ?></td>
                <td><?= htmlspecialchars($row['DiaChi']) ?></td>
                <td class="partner-phone"><?= htmlspecialchars($row['SDT']) ?></td>
                <td><?= htmlspecialchars($row['Email']) ?></td>
                <td class="text-center">
                    <button class="btn btn-sm btn-warning me-2"
                        onclick='showEditModal(<?= json_encode($row, JSON_HEX_APOS|JSON_HEX_QUOT) ?>)'>
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-danger"
                        onclick='deletePartner("<?= htmlspecialchars($row['MaDT']) ?>")'>
                        <i class="fas fa-trash-alt"></i>
                    </button>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php
}
?>