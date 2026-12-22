<?php

function createExpense(PDO $pdo, string $payerEmail, string $concept, string $amount): bool
{
    $sql = 'INSERT INTO Expenses (payer_email,concept,amount)
            VALUES (:payer,:concept,:amount)';

    try{
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':payer' => $payerEmail,
            ':concept' => $concept,
            ':amount' => $amount,
        ]);
        return true;
    } catch (PDOException $e){
        error_log('createExpense: ' . $e->getMessage());
        return false;
    }
}

function getActiveExpenses(PDO $pdo): array
{
    $sql = 'SELECT e.id, e.payer_email, u.nickname, e.concept, e.amount, e.registration_date
            FROM Expenses e
            JOIN Users u ON u.email = e.payer_email
            WHERE e.is_settled = 0
            ORDER BY e.registration_date DESC, e.id DESC';

    try{
        return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }catch(PDOException $e){
        error_log('getActiveExpenses: ' . $e->getMessage());
        return [];
    }
}

function deleteExpense(PDO $pdo, int $id, string $payerEmail): bool
{
    $sql = 'DELETE FROM Expenses 
            WHERE id = :id 
            AND payer_email = :payer AND is_settled = 0';
    try{
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':id' => $id,
            ':payer' => $payerEmail,
        ]);
        return $stmt->rowCount() === 1;
    } catch (PDOException $e){
        error_log('deleteExpense: ' . $e->getMessage());
        return false;
    }
}

function getBalances(PDO $pdo): array {
    $sql = "SELECT u.email, u.nickname, COALESCE(SUM(e.amount), 0) 
            AS paid 
            FROM Users u 
            LEFT JOIN Expenses e 
            ON e.payer_email = u.email 
            AND e.is_settled = 0 
            GROUP BY u.email, u.nickname 
            ORDER BY u.nickname";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $total = 0;
    foreach ($rows as $row) {
        $total += (float) $row['paid'];
    }

    $numUsers = count($rows);
    $share = $numUsers > 0 ? $total / $numUsers : 0;

    $balances = [];
    foreach ($rows as $row) {
        $paid = (float) $row['paid'];
        $balances[] = [
            'email'    => $row['email'],
            'nickname' => $row['nickname'],
            'paid'     => $paid,
            'share'    => $share,
            'balance'  => round($paid - $share, 2),
        ];
    }
    return $balances;
}

function settleAllExpenses(PDO $pdo): int {
    $sql = "UPDATE Expenses
            SET is_settled = 1
            WHERE is_settled = 0";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    return $stmt->rowCount();
}