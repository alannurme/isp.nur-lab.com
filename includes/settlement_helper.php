<?php
class SettlementHelper {
    public static function record($payment_id) {
        $db = Database::getInstance();
        $payment = $db->fetchOne("SELECT * FROM automated_payments WHERE id = ?", [$payment_id]);
        
        if (!$payment) return false;

        $payload = json_decode($payment['payload'], true);
        $use_global = $payload['use_global'] ?? 0;

        // Settlements only apply if Super Admin's gateway was used AND it's a company-received payment
        // We exclude 'subscription' and 'sms_recharge' because those are already 100% Super Admin earnings.
        if ($use_global && !in_array($payment['payment_type'], ['subscription', 'sms_recharge'])) {
            
            // Check if already recorded to prevent duplicates
            $existing = $db->fetchOne("SELECT id FROM company_settlements WHERE payment_id = ?", [$payment_id]);
            if ($existing) return true;

            $comm_pct = (float)($db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'gateway_commission'")['setting_value'] ?? 10);
            
            $total_amount = (float)$payment['amount'];
            $commission_amount = ($total_amount * $comm_pct) / 100;
            $settlement_amount = $total_amount - $commission_amount;

            return $db->exec(
                "INSERT INTO company_settlements (company_id, payment_id, total_amount, commission_amount, settlement_amount, status) VALUES (?, ?, ?, ?, ?, ?)",
                [$payment['company_id'], $payment_id, $total_amount, $commission_amount, $settlement_amount, 'pending']
            );
        }
        
        return false;
    }
}
