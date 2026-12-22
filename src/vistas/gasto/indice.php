<?php
$gastos = getActiveExpenses($pdo);
?>

<div class="well">
  <h3>Gastos activos</h3>

  <?php if (count($gastos) > 0): ?>
    <div class="form-inline" style="margin-bottom: 10px;">
      <div class="form-group">
        <label for="filterConcept" class="sr-only">Buscar por concepto</label>
        <input type="text" id="filterConcept" class="form-control" placeholder="Buscar por concepto…">
      </div>
      <div class="checkbox" style="margin-left: 15px;">
        <label><input type="checkbox" id="filterMine"> Solo pagados por mí</label>
      </div>
    </div>
    <div class="table-responsive">
      <table class="table table-striped">
        <thead>
          <tr>
            <th>Fecha</th>
            <th>Pagador</th>
            <th>Concepto</th>
            <th class="text-right">Importe</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody id="expensesBody">
          <?php foreach ($gastos as $gasto): ?>
            <tr data-mine="<?= $gasto['payer_email'] === ($_SESSION['user_email'] ?? '') ? '1' : '0' ?>">
              <td><?= e(date('d/m/Y H:i', strtotime($gasto['registration_date']))) ?></td>
              <td><?= e($gasto['nickname']) ?></td>
              <td class="concept"><?= e($gasto['concept']) ?></td>
              <td class="text-right"><?= e(number_format((float) $gasto['amount'], 2, ',', '.')) ?> €</td>
              <td>
                <?php if ($gasto['payer_email'] === ($_SESSION['user_email'] ?? '')): ?>
                  <form action="<?= RAIZ_URL ?>src/controladores/gasto.php" method="post" style="display: inline-block;"
                    onsubmit="return confirm('¿Seguro que quieres anular este gasto?');">
                    <input type="hidden" name="cancelExpense" value="1">
                    <input type="hidden" name="fId" value="<?= (int) $gasto['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-danger">Anular</button>
                  </form>
                <?php else: ?>
                  <span class="text-muted">—</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p id="noResults" class="text-muted" style="display: none;">Ningún gasto coincide con el filtro.</p>
  <?php else: ?>
    <p class="text-muted">No hay gastos activos.</p>
  <?php endif; ?>
</div>