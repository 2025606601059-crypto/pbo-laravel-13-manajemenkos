USE manajemen_indekos;

CREATE TABLE annual_prepayments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT UNSIGNED NOT NULL,
    room_id INT UNSIGNED NOT NULL,
    invoice_number VARCHAR(30) NOT NULL UNIQUE,
    period_start DATE NOT NULL,
    period_end DATE NOT NULL,
    monthly_room_rate DECIMAL(12,2) NOT NULL,
    discount_rate DECIMAL(5,2) NOT NULL DEFAULT 10.00,
    gross_amount DECIMAL(12,2) NOT NULL,
    discount_amount DECIMAL(12,2) NOT NULL,
    total_amount DECIMAL(12,2) NOT NULL,
    payment_status ENUM('Belum Lunas', 'Lunas') NOT NULL DEFAULT 'Lunas',
    payment_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_annual_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    CONSTRAINT fk_annual_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE,
    KEY idx_annual_tenant_period (tenant_id, period_start, period_end),
    KEY idx_annual_payment_date (payment_date)
) ENGINE=InnoDB;

ALTER TABLE billings
    ADD COLUMN annual_prepayment_id INT UNSIGNED NULL AFTER tenant_id,
    ADD CONSTRAINT fk_billing_annual_prepayment
        FOREIGN KEY (annual_prepayment_id) REFERENCES annual_prepayments(id)
        ON DELETE SET NULL;
