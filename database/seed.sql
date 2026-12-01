-- Demo Seed Data for Multi-Tier B2B Distributor & Credit-Limit Order Portal
-- Default password for all seeded active accounts: Password@123

USE `distributor_portal_db`;

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE `login_attempts`;
TRUNCATE TABLE `credit_limit_logs`;
TRUNCATE TABLE `notifications`;
TRUNCATE TABLE `order_status_history`;
TRUNCATE TABLE `invoices`;
TRUNCATE TABLE `payment_ledgers`;
TRUNCATE TABLE `order_items`;
TRUNCATE TABLE `orders`;
TRUNCATE TABLE `tier_pricing`;
TRUNCATE TABLE `products`;
TRUNCATE TABLE `retailers`;
TRUNCATE TABLE `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Users (Password for all: Password@123)
INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`, `status`) VALUES
(1, 'Rajesh Kulkarni', 'admin@meridiandist.in', '$2y$12$0x7ZAPok0YhR9yn9dGQj9.yrv./YB8.lLApbHNX2F6ndqkeQZalqa', 'admin', 1),
(2, 'Arjun Mehta', 'arjun.mehta@meridiandist.in', '$2y$12$AQt4X5NFGT0lWRPT9pmSyeI977IwKM1IjZnEnEqJ.Wd93Ief.CBdq', 'sales_rep', 1),
(3, 'Priya Sharma', 'priya.sharma@meridiandist.in', '$2y$12$gmIbduP0DVZ6Rl4zEQvBkOlGQquopcrEarx1Xgc9rwfitufhb6B4u', 'sales_rep', 1),
(4, 'Kavita Nair', 'kavita.nair@meridiandist.in', '$2y$12$DmzMmBzuPiJdlK.SRt6ZvOvGm4Cg0d52IgZiBJcxUuU88MFTSlOpO', 'credit_manager', 1),
(5, 'Vikram Joshi', 'vikram.joshi@meridiandist.in', '$2y$12$tohFpe7ZO8dLGEYOyCQ.tePCsZ4nJ.HfOV5HWAEZ3.UKpT5dTtwfi', 'warehouse', 1),
(6, 'Suresh Verma', 'inactive.rep@meridiandist.in', '$2y$12$c4.NeTOgUpX4J8udSAWzH.wLM.VEYYjeG60ly8vOff61u3TmcFB6m', 'sales_rep', 0);

-- 2. Retailers
INSERT INTO `retailers` (`id`, `shop_name`, `gst_number`, `tier`, `credit_limit`, `current_exposure`, `assigned_sales_rep_id`, `address`, `state`, `phone`) VALUES
(1, 'Mahalaxmi Super Mart', '27AABCM4512H1Z8', 'gold', 300000.00, 115000.00, 2, '14 Linking Road, Bandra West, Mumbai - 400050', 'Maharashtra', '9820112233'),
(2, 'Sai Krupa Pharmacy & FMCG', '27AAACS8819M1Z2', 'silver', 150000.00, 132000.00, 2, 'Shop 8, FC Road, Shivajinagar, Pune - 411004', 'Maharashtra', '9822445566'),
(3, 'Patel Mega Traders', '24AAECP7721K1Z4', 'bronze', 80000.00, 64000.00, 2, '201 Ring Road, Navrangpura, Ahmedabad - 380009', 'Gujarat', '9825098765'),
(4, 'Deccan Retail Hub', '29AAACD1190F1Z9', 'gold', 250000.00, 45000.00, 3, '72 MG Road, Indiranagar, Bengaluru - 560038', 'Karnataka', '9845011223'),
(5, 'Navrang General Stores', '27AABCN3302E1Z1', 'silver', 120000.00, 95000.00, 3, 'Plot 19, Civil Lines, Nagpur - 440001', 'Maharashtra', '9823077889'),
(6, 'Kaveri Distributors Mart', '27AAACK9943L1Z6', 'bronze', 60000.00, 0.00, 3, '33 Station Road, Thane West - 400601', 'Maharashtra', '9819234567');

-- 3. Products (includes low stock SKUs <= 25 for admin alerts)
INSERT INTO `products` (`id`, `sku`, `name`, `base_price`, `tax_rate_pct`, `stock_qty`, `hsn_code`) VALUES
(1, 'FMCG-OIL-01', 'Fortune Sunlite Refined Sunflower Oil 15L Tin', 2100.00, 5.00, 180, '15121910'),
(2, 'FMCG-ATT-02', 'Aashirvaad Whole Wheat Chakki Atta 50kg Bag', 1950.00, 5.00, 240, '11010000'),
(3, 'PHRM-VIT-03', 'HealthVit Multivitamin & Zinc (Box of 100 Strips)', 1250.00, 12.00, 320, '30049099'),
(4, 'FMCG-BEV-04', 'Tata Tea Gold 1kg Wholesale Carton (10 Packs)', 4500.00, 5.00, 95, '09024020'),
(5, 'FMCG-DET-05', 'Surf Excel Matic Liquid 2L Case (8 Bottles)', 2800.00, 18.00, 140, '34022090'),
(6, 'ELEC-LED-06', 'Philips 12W LED Bulb Master Pack (20 Units)', 1800.00, 18.00, 18, '85395000'),
(7, 'PHRM-SAN-07', 'Dettol Antiseptic Liquid 5L Can (Case of 4)', 3600.00, 12.00, 110, '30049099'),
(8, 'ELEC-EXT-08', 'Anchor Surge Protector 6-Socket Spike Guard (10 Units)', 3200.00, 18.00, 12, '85366990'),
(9, 'FMCG-BIS-09', 'Britannia Good Day Butter Master Carton (120 Packs)', 2200.00, 18.00, 210, '19053100'),
(10, 'ELEC-AC-10', 'Voltas Heavy Duty Stabilizer 4kVA (Single Unit)', 4800.00, 28.00, 65, '90328990');

-- 4. Tier Pricing & Quantity Slabs (min_qty = 1, 10, 25)
INSERT INTO `tier_pricing` (`product_id`, `tier`, `discounted_price`, `min_qty`) VALUES
-- Product 1 (Base 2100)
(1, 'gold', 1960.00, 1),
(1, 'gold', 1890.00, 10),
(1, 'gold', 1820.00, 25),
(1, 'silver', 2020.00, 1),
(1, 'silver', 1950.00, 10),
(1, 'bronze', 2070.00, 1),
(1, 'bronze', 2010.00, 10),

-- Product 2 (Base 1950)
(2, 'gold', 1820.00, 1),
(2, 'gold', 1760.00, 10),
(2, 'silver', 1880.00, 1),
(2, 'silver', 1830.00, 10),
(2, 'bronze', 1920.00, 1),

-- Product 3 (Base 1250)
(3, 'gold', 1120.00, 1),
(3, 'gold', 1050.00, 10),
(3, 'silver', 1180.00, 1),
(3, 'silver', 1130.00, 10),
(3, 'bronze', 1220.00, 1),

-- Product 4 (Base 4500)
(4, 'gold', 4200.00, 1),
(4, 'gold', 4050.00, 10),
(4, 'silver', 4320.00, 1),
(4, 'bronze', 4420.00, 1),

-- Product 5 (Base 2800)
(5, 'gold', 2580.00, 1),
(5, 'gold', 2480.00, 10),
(5, 'silver', 2680.00, 1),
(5, 'silver', 2600.00, 10),
(5, 'bronze', 2750.00, 1),

-- Product 6 (Base 1800)
(6, 'gold', 1650.00, 1),
(6, 'silver', 1720.00, 1),
(6, 'bronze', 1770.00, 1),

-- Product 7 (Base 3600)
(7, 'gold', 3350.00, 1),
(7, 'gold', 3200.00, 10),
(7, 'silver', 3460.00, 1),
(7, 'bronze', 3540.00, 1),

-- Product 8 (Base 3200)
(8, 'gold', 2950.00, 1),
(8, 'silver', 3060.00, 1),
(8, 'bronze', 3150.00, 1),

-- Product 9 (Base 2200)
(9, 'gold', 2000.00, 1),
(9, 'gold', 1920.00, 10),
(9, 'silver', 2090.00, 1),
(9, 'bronze', 2160.00, 1),

-- Product 10 (Base 4800)
(10, 'gold', 4450.00, 1),
(10, 'silver', 4600.00, 1),
(10, 'bronze', 4720.00, 1);

-- 5. Orders (Demonstrates CONFIRMED, DISPATCHED, DELIVERED/INVOICED, PAID, CREDIT_HOLD, REJECTED, and Override)
INSERT INTO `orders` (`id`, `order_number`, `retailer_id`, `sales_rep_id`, `subtotal`, `tax_total`, `grand_total`, `paid_amount`, `status`, `override_approved_by`, `override_reason`, `override_approved_at`, `hold_reason`, `reject_reason`, `created_at`) VALUES
-- 108 days old unpaid order for Patel Mega Traders (90+ day ageing bucket)
(1, 'ORD-20260815-1001', 3, 2, 57142.86, 6857.14, 64000.00, 0.00, 'DISPATCHED', NULL, NULL, NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 108 DAY)),
-- 57 days old unpaid order for Sai Krupa Pharmacy (31-60 day ageing bucket)
(2, 'ORD-20261005-1002', 2, 2, 73214.29, 8785.71, 82000.00, 0.00, 'DELIVERED/INVOICED', NULL, NULL, NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 57 DAY)),
-- 18 days old confirmed order for Sai Krupa Pharmacy (awaiting warehouse dispatch)
(3, 'ORD-20261113-1003', 2, 2, 47619.05, 2380.95, 50000.00, 0.00, 'CONFIRMED', NULL, NULL, NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 18 DAY)),
-- Paid historical order for Mahalaxmi Super Mart
(4, 'ORD-20261015-1004', 1, 2, 71428.57, 3571.43, 75000.00, 75000.00, 'PAID', NULL, NULL, NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 47 DAY)),
-- Override-approved confirmed order for Mahalaxmi Super Mart
(5, 'ORD-20261115-1005', 1, 2, 102678.57, 12321.43, 115000.00, 0.00, 'CONFIRMED', 4, 'Festival season stock-up approved; Gold tier consistent payer.', DATE_SUB(NOW(), INTERVAL 15 DAY), 'Exceeded temporary limit before payment clearing.', NULL, DATE_SUB(NOW(), INTERVAL 16 DAY)),
-- Dispatched inter-state order for Deccan Retail Hub
(6, 'ORD-20261120-1006', 4, 3, 40178.57, 4821.43, 45000.00, 0.00, 'DISPATCHED', NULL, NULL, NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 11 DAY)),
-- 42 days old delivered order for Navrang General Stores (31-60 day ageing bucket)
(7, 'ORD-20261020-1007', 5, 3, 84821.43, 10178.57, 95000.00, 0.00, 'DELIVERED/INVOICED', NULL, NULL, NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 42 DAY)),
-- Pending CREDIT_HOLD order #1 (oldest in queue)
(8, 'ORD-20261129-1008', 2, 2, 34125.00, 4095.00, 38220.00, 0.00, 'CREDIT_HOLD', NULL, NULL, NULL, 'Order total exceeds available credit of ₹18,000.00 by ₹20,220.00', NULL, DATE_SUB(NOW(), INTERVAL 2 DAY)),
-- Pending CREDIT_HOLD order #2
(9, 'ORD-20261130-1009', 3, 2, 24120.00, 4341.60, 28461.60, 0.00, 'CREDIT_HOLD', NULL, NULL, NULL, 'Order total exceeds available credit of ₹16,000.00 by ₹12,461.60', NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),
-- Rejected order example
(10, 'ORD-20261125-1010', 5, 3, 40677.97, 7322.03, 48000.00, 0.00, 'REJECTED', NULL, NULL, NULL, 'Order total exceeds available credit by ₹23,000.00', 'Pending 42-day overdue invoice must be settled at least 50% before fresh credit.', DATE_SUB(NOW(), INTERVAL 6 DAY));

-- 6. Order Items
INSERT INTO `order_items` (`order_id`, `product_id`, `qty`, `applied_unit_price`, `tax_rate_pct`, `line_taxable`, `line_tax`, `line_total`) VALUES
(1, 3, 40, 1220.00, 12.00, 48800.00, 5856.00, 54656.00),
(1, 7, 2, 4171.43, 12.00, 8342.86, 1001.14, 9344.00),
(2, 3, 30, 1130.00, 12.00, 33900.00, 4068.00, 37968.00),
(2, 7, 11, 3574.03, 12.00, 39314.29, 4717.71, 44032.00),
(3, 1, 24, 1984.13, 5.00, 47619.05, 2380.95, 50000.00),
(4, 1, 20, 1890.00, 5.00, 37800.00, 1890.00, 39690.00),
(4, 2, 19, 1769.92, 5.00, 33628.57, 1681.43, 35310.00),
(5, 3, 50, 1050.00, 12.00, 52500.00, 6300.00, 58800.00),
(5, 7, 15, 3345.24, 12.00, 50178.57, 6021.43, 56200.00),
(6, 7, 12, 3348.21, 12.00, 40178.57, 4821.43, 45000.00),
(7, 3, 75, 1130.95, 12.00, 84821.43, 10178.57, 95000.00),
(8, 3, 25, 1130.00, 12.00, 28250.00, 3390.00, 31640.00),
(8, 7, 2, 2937.50, 12.00, 5875.00, 705.00, 6580.00),
(9, 9, 10, 2160.00, 18.00, 21600.00, 3888.00, 25488.00),
(9, 8, 1, 2520.00, 18.00, 2520.00, 453.60, 2973.60),
(10, 5, 15, 2600.00, 18.00, 39000.00, 7020.00, 46020.00),
(10, 6, 1, 1677.97, 18.00, 1677.97, 302.03, 1980.00);

-- 7. Payment Ledgers (Sum of DEBIT - Sum of CREDIT == retailers.current_exposure for every retailer)
INSERT INTO `payment_ledgers` (`retailer_id`, `order_id`, `transaction_type`, `amount`, `payment_mode`, `reference_no`, `notes`, `created_by`, `created_at`) VALUES
(3, 1, 'DEBIT', 64000.00, 'ORDER_DEBIT', 'ORD-20260815-1001', 'Order confirmed within credit limit', 2, DATE_SUB(NOW(), INTERVAL 108 DAY)),
(1, 4, 'DEBIT', 75000.00, 'ORDER_DEBIT', 'ORD-20261015-1004', 'Order confirmed within credit limit', 2, DATE_SUB(NOW(), INTERVAL 47 DAY)),
(1, 4, 'CREDIT', 75000.00, 'Bank Transfer', 'NEFT-HDFC-883421', 'Full settlement of ORD-20261015-1004', 2, DATE_SUB(NOW(), INTERVAL 18 DAY)),
(2, 2, 'DEBIT', 82000.00, 'ORDER_DEBIT', 'ORD-20261005-1002', 'Order confirmed within credit limit', 2, DATE_SUB(NOW(), INTERVAL 57 DAY)),
(5, 7, 'DEBIT', 95000.00, 'ORDER_DEBIT', 'ORD-20261020-1007', 'Order confirmed within credit limit', 3, DATE_SUB(NOW(), INTERVAL 42 DAY)),
(2, 3, 'DEBIT', 50000.00, 'ORDER_DEBIT', 'ORD-20261113-1003', 'Order confirmed within credit limit', 2, DATE_SUB(NOW(), INTERVAL 18 DAY)),
(1, 5, 'DEBIT', 115000.00, 'ORDER_DEBIT', 'ORD-20261115-1005', 'Order confirmed via Credit Manager override', 4, DATE_SUB(NOW(), INTERVAL 15 DAY)),
(4, 6, 'DEBIT', 45000.00, 'ORDER_DEBIT', 'ORD-20261120-1006', 'Order confirmed within credit limit', 3, DATE_SUB(NOW(), INTERVAL 11 DAY));

-- 8. Order Status History
INSERT INTO `order_status_history` (`order_id`, `old_status`, `new_status`, `changed_by`, `note`, `changed_at`) VALUES
(1, NULL, 'CONFIRMED', 2, 'Auto-confirmed within approved credit limit', DATE_SUB(NOW(), INTERVAL 108 DAY)),
(1, 'CONFIRMED', 'DISPATCHED', 5, 'Dispatched from Mumbai central warehouse', DATE_SUB(NOW(), INTERVAL 107 DAY)),
(2, NULL, 'CONFIRMED', 2, 'Auto-confirmed within approved credit limit', DATE_SUB(NOW(), INTERVAL 57 DAY)),
(2, 'CONFIRMED', 'DISPATCHED', 5, 'Dispatched via Pune route van', DATE_SUB(NOW(), INTERVAL 56 DAY)),
(2, 'DISPATCHED', 'DELIVERED/INVOICED', 5, 'Delivered & signed by shop owner', DATE_SUB(NOW(), INTERVAL 54 DAY)),
(3, NULL, 'CONFIRMED', 2, 'Auto-confirmed within approved credit limit', DATE_SUB(NOW(), INTERVAL 18 DAY)),
(4, NULL, 'CONFIRMED', 2, 'Auto-confirmed within approved credit limit', DATE_SUB(NOW(), INTERVAL 47 DAY)),
(4, 'CONFIRMED', 'DISPATCHED', 5, 'Dispatched', DATE_SUB(NOW(), INTERVAL 46 DAY)),
(4, 'DISPATCHED', 'DELIVERED/INVOICED', 5, 'Delivered & invoiced', DATE_SUB(NOW(), INTERVAL 44 DAY)),
(4, 'DELIVERED/INVOICED', 'PAID', 2, 'Marked PAID after full payment NEFT-HDFC-883421', DATE_SUB(NOW(), INTERVAL 18 DAY)),
(5, NULL, 'CREDIT_HOLD', 2, 'Held: exceeded temporary limit before payment clearing', DATE_SUB(NOW(), INTERVAL 16 DAY)),
(5, 'CREDIT_HOLD', 'CONFIRMED', 4, 'Override approved: Festival season stock-up approved; Gold tier consistent payer.', DATE_SUB(NOW(), INTERVAL 15 DAY)),
(6, NULL, 'CONFIRMED', 3, 'Auto-confirmed within approved credit limit', DATE_SUB(NOW(), INTERVAL 11 DAY)),
(6, 'CONFIRMED', 'DISPATCHED', 5, 'Inter-state dispatch to Bengaluru', DATE_SUB(NOW(), INTERVAL 10 DAY)),
(7, NULL, 'CONFIRMED', 3, 'Auto-confirmed within approved credit limit', DATE_SUB(NOW(), INTERVAL 42 DAY)),
(7, 'CONFIRMED', 'DISPATCHED', 5, 'Dispatched to Nagpur', DATE_SUB(NOW(), INTERVAL 41 DAY)),
(7, 'DISPATCHED', 'DELIVERED/INVOICED', 5, 'Delivered & invoiced', DATE_SUB(NOW(), INTERVAL 39 DAY)),
(8, NULL, 'CREDIT_HOLD', 2, 'Order total exceeds available credit of ₹18,000.00 by ₹20,220.00', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(9, NULL, 'CREDIT_HOLD', 2, 'Order total exceeds available credit of ₹16,000.00 by ₹12,461.60', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(10, NULL, 'CREDIT_HOLD', 3, 'Order total exceeds available credit by ₹23,000.00', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(10, 'CREDIT_HOLD', 'REJECTED', 4, 'Pending 42-day overdue invoice must be settled at least 50% before fresh credit.', DATE_SUB(NOW(), INTERVAL 5 DAY));

-- 9. Invoices (for dispatched/delivered/paid orders; PDFs generated on demand if file not yet cached)
INSERT INTO `invoices` (`invoice_number`, `financial_year`, `seq_no`, `order_id`, `invoice_date`, `taxable_total`, `cgst`, `sgst`, `igst`, `grand_total`, `pdf_path`, `generated_by`) VALUES
('INV/2026-27/0001', '2026-27', 1, 1, DATE_SUB(CURDATE(), INTERVAL 107 DAY), 57142.86, 0.00, 0.00, 6857.14, 64000.00, 'storage/invoices/INV_2026-27_0001.pdf', 5),
('INV/2026-27/0002', '2026-27', 2, 2, DATE_SUB(CURDATE(), INTERVAL 56 DAY), 73214.29, 4392.86, 4392.85, 0.00, 82000.00, 'storage/invoices/INV_2026-27_0002.pdf', 5),
('INV/2026-27/0003', '2026-27', 3, 4, DATE_SUB(CURDATE(), INTERVAL 46 DAY), 71428.57, 1785.72, 1785.71, 0.00, 75000.00, 'storage/invoices/INV_2026-27_0003.pdf', 5),
('INV/2026-27/0004', '2026-27', 4, 7, DATE_SUB(CURDATE(), INTERVAL 41 DAY), 84821.43, 5089.29, 5089.28, 0.00, 95000.00, 'storage/invoices/INV_2026-27_0004.pdf', 5),
('INV/2026-27/0005', '2026-27', 5, 6, DATE_SUB(CURDATE(), INTERVAL 10 DAY), 40178.57, 0.00, 0.00, 4821.43, 45000.00, 'storage/invoices/INV_2026-27_0005.pdf', 5);

-- 10. Notifications
INSERT INTO `notifications` (`user_id`, `message`, `link`, `is_read`, `created_at`) VALUES
(4, 'Credit Hold: ORD-20261129-1008 for Sai Krupa Pharmacy & FMCG (Over by ₹20,220.00)', '/credit/holds/8', 0, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(4, 'Credit Hold: ORD-20261130-1009 for Patel Mega Traders (Over by ₹12,461.60)', '/credit/holds/9', 0, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(2, 'Override Approved: Order ORD-20261115-1005 for Mahalaxmi Super Mart was confirmed by Kavita Nair.', '/sales/orders/5', 1, DATE_SUB(NOW(), INTERVAL 15 DAY)),
(3, 'Order Rejected: ORD-20261125-1010 for Navrang General Stores was rejected by Credit Manager.', '/sales/orders/10', 0, DATE_SUB(NOW(), INTERVAL 5 DAY));

-- 11. Credit Limit Logs
INSERT INTO `credit_limit_logs` (`retailer_id`, `old_limit`, `new_limit`, `changed_by`, `reason`, `changed_at`) VALUES
(1, 250000.00, 300000.00, 1, 'Annual Gold-tier volume review upgrade', DATE_SUB(NOW(), INTERVAL 35 DAY)),
(2, 125000.00, 150000.00, 1, 'Added Pune Pharma product line', DATE_SUB(NOW(), INTERVAL 28 DAY));
