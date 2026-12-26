<?php
require_once RAIZ_FISICA . 'src/modelos/gasto.php';

switch ($method) {
    case 'GET':
        $balances = getBalances($pdo);

        $total = 0;
        foreach ($balances as $row) {
            $total += $row['paid'];
        }
        $share = count($balances) > 0 ? $balances[0]['share'] : 0;

        respondJson(200, [
            'estado'    => 'ok',
            'mensaje'   => 'Balance calculado con éxito',
            'total'     => round($total, 2),
            'share'     => round($share, 2),
            'balances'  => $balances,
        ]);

    case 'POST':
        if ($action !== 'liquidar') {
            respondJson(400, ['estado' => 'error', 'mensaje' => 'Acción no válida. Usa accion=liquidar.']);
        }

        try {
            $settled = settleAllExpenses($pdo);
        } catch (PDOException $ex) {
            respondJson(500, ['estado' => 'error', 'mensaje' => 'Error interno al liquidar los gastos.']);
        }

        respondJson(200, [
            'estado'    => 'ok',
            'mensaje'   => $settled > 0 ? 'Gastos liquidados correctamente.' : 'No había gastos activos que liquidar.',
            'liquidados'=> $settled,
        ]);
        
    default:

    respondJson(405, ['estado' => 'error', 'mensaje' => 'Método HTTP no permitido para este recurso.']);
}