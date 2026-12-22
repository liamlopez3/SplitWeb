<?php

$balances = getBalances($pdo);
$total = 0;
foreach ($balances as $row) {
    $total += $row['paid'];
}
$share = count($balances) > 0 ? $balances[0]['share'] : 0;
?>
<h2>Balance</h2>
<p>
    Total de gastos activos: <strong><?= number_format($total, 2, ',', '.') ?> €</strong> ·
    Parte de cada usuario: <strong><?= number_format($share, 2, ',', '.') ?> €</strong>
</p>

<div class="table-responsive">
    <table class="table table-striped">
        <thead>
            <tr>
                <th>Usuario</th>
                <th class="text-right">Ha pagado</th>
                <th class="text-right">Balance</th>
                <th>Situación</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($balances as $row): ?>
                <?php
                $b = $row['balance'];
                if ($b > 0) {
                    $class = 'text-success';
                    $sign = '+';
                    $status = 'Le deben';
                } elseif ($b < 0) {
                    $class = 'text-danger';
                    $sign = '-';
                    $status = 'Debe';
                } else {
                    $class = 'text-muted';
                    $sign = '';
                    $status = 'En paz';
                }
                ?>
                <tr>
                    <td>
                        <?= e($row['nickname']) ?>
                        <?php if ($row['email'] === $_SESSION['user_email']): ?>
                            <span class="label label-info">tú</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-right"><?= number_format($row['paid'], 2, ',', '.') ?> €</td>
                    <td class="text-right <?= $class ?>">
                        <strong><?= $sign . number_format(abs($b), 2, ',', '.') ?> €</strong>
                    </td>
                    <td class="<?= $class ?>"><?= $status ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php if ($total > 0): ?>
    <form method="post" action="<?= RAIZ_URL ?>src/controladores/gasto.php"
        onsubmit="return confirm('¿Liquidar todos los gastos? Los balances volverán a 0.');">
        <button type="submit" name="settleUp" class="btn btn-warning">
            Liquidar todos los gastos
        </button>
    </form>
<?php endif; ?>