-- ============================================================================
-- Microsoft SQL Server (T-SQL / SSMS) Script
-- Synchronized with UniFood (PostgreSQL) & Friend 1's MariaDB (customer, food)
-- Tables: [dbo].[ORDER], [dbo].[ORDER_FOOD]
-- ============================================================================

-- Drop child table first if re-running
IF OBJECT_ID('dbo.ORDER_FOOD', 'U') IS NOT NULL
    DROP TABLE [dbo].[ORDER_FOOD];
GO

IF OBJECT_ID('dbo.ORDER', 'U') IS NOT NULL
    DROP TABLE [dbo].[ORDER];
GO

-- ----------------------------------------------------------------------------
-- 1. Table: [dbo].[ORDER] (Synced with UniFood PostgreSQL `orders`)
-- ----------------------------------------------------------------------------
CREATE TABLE [dbo].[ORDER] (
    [order_id]         VARCHAR(10)    NOT NULL,   -- Matches UniFood `order_code` (e.g. UF-403)
    [unifood_order_id] INT            NULL,       -- Syncs with UniFood `orders.id`
    [buyer_id]         VARCHAR(10)    NOT NULL,   -- Syncs with Friend 1 `customer.customer_id` (C04, C07...)
    [unifood_user_id]  INT            NULL,       -- Syncs with UniFood `users.id`
    [seller_id]        INT            NULL,       -- Syncs with UniFood `sellers.id` (1 = Mirul, 2 = AL Baek)
    [runner_id]        VARCHAR(10)    NULL,       -- Syncs with Rider ID (R01 = Muhammad Alif)
    [unifood_rider_id] INT            NULL,       -- Syncs with UniFood `riders.id`
    [order_type]       VARCHAR(20)    NOT NULL DEFAULT 'delivery',
    [delivery_spot]    VARCHAR(150)   NULL,
    [order_date]       DATETIME       NULL DEFAULT GETDATE(),
    [status]           VARCHAR(50)    NULL DEFAULT 'preparing',
    [delivery_fee]     DECIMAL(10, 2) NOT NULL DEFAULT 2.00,
    [total_amount]     DECIMAL(10, 2) NOT NULL,
    [payment_method]   VARCHAR(50)    NULL DEFAULT 'UniFood E-Wallet',
    [customer_name]    VARCHAR(150)   NULL,
    [stall_label]      VARCHAR(150)   NULL,
    [note]             VARCHAR(255)   NULL,

    CONSTRAINT [PK_ORDER] PRIMARY KEY CLUSTERED ([order_id] ASC),
    CONSTRAINT [UQ_ORDER_UNIFOOD_ID] UNIQUE ([unifood_order_id])
);
GO

-- ----------------------------------------------------------------------------
-- 2. Table: [dbo].[ORDER_FOOD] (Synced with UniFood `order_items` & Friend 1 `food`)
-- ----------------------------------------------------------------------------
CREATE TABLE [dbo].[ORDER_FOOD] (
    [order_id]        VARCHAR(10)    NOT NULL,   -- FK to [dbo].[ORDER]([order_id])
    [food_id]         VARCHAR(10)    NOT NULL,   -- Syncs with Friend 1 `food.food_id` (F01..F11)
    [unifood_menu_id] INT            NULL,       -- Syncs with UniFood `menu_items.id` (1..8)
    [item_name]       VARCHAR(150)   NULL,
    [unit_price]      DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    [quantity]        INT            NOT NULL,
    [subtotal]        DECIMAL(10, 2) NOT NULL,
    [special_notes]   VARCHAR(255)   NULL,

    CONSTRAINT [PK_ORDER_FOOD] PRIMARY KEY CLUSTERED ([order_id] ASC, [food_id] ASC),
    CONSTRAINT [FK_ORDER_FOOD_ORDER] FOREIGN KEY ([order_id])
        REFERENCES [dbo].[ORDER]([order_id])
        ON DELETE CASCADE
        ON UPDATE CASCADE
);
GO

-- ----------------------------------------------------------------------------
-- 3. Synchronized Data from UniFood PostgreSQL `orders`
--    ID Mapping:
--      C04 = Ahmad Rayyan (users.id = 1)
--      C07 = Sofea        (users.id = 13)
--      R01 = Muhammad Alif (riders.id = 1)
--      F01 = Nasi Lemak Ayam Berempah (menu_items.id = 1, RM 8.50)
--      F03 = Crispy Kaya Butter Toast & Eggs (menu_items.id = 3, RM 5.20)
--      F08 = Nasi Putih Ayam Buttermilk (menu_items.id = 8, RM 7.00)
-- ----------------------------------------------------------------------------
INSERT INTO [dbo].[ORDER] (
    [order_id], [unifood_order_id], [buyer_id], [unifood_user_id], [seller_id],
    [runner_id], [unifood_rider_id], [order_type], [delivery_spot], [order_date],
    [status], [delivery_fee], [total_amount], [payment_method], [customer_name],
    [stall_label], [note]
) VALUES
('UF-403', 1, 'C04', 1,  1, 'R01', 1, 'delivery', 'Kolej Kediaman Satria', '2026-11-26 20:41:17', 'completed', 2.00, 15.20, 'UniFood E-Wallet', 'Ahmad Rayyan', 'Cafe Abang Mirul Gemok', 'satria tuah 2-03-E'),
('UF-850', 2, 'C04', 1,  2, 'R01', 1, 'delivery', 'Kolej Kediaman Satria', '2026-11-27 18:20:05', 'completed', 2.00, 90.50, 'UniFood E-Wallet', 'Ahmad Rayyan', 'AL Baek Cafe',           'satria tuah 2-03-E'),
('UF-965', 3, 'C04', 1,  1, 'R01', 1, 'delivery', 'Kolej Kediaman Satria', '2026-11-28 13:19:46', 'ready',     2.00, 33.50, 'UniFood E-Wallet', 'Ahmad Rayyan', 'Cafe Abang Mirul Gemok', 'satria tuah 2-03-E'),
('UF-530', 4, 'C07', 13, 2, 'R01', 1, 'delivery', 'Kolej Kediaman Satria', '2026-11-30 11:02:36', 'completed', 2.00, 22.50, 'UniFood E-Wallet', 'Sofea',        'AL Baek Cafe',           'satria tuah 2-03-E');
GO

INSERT INTO [dbo].[ORDER_FOOD] (
    [order_id], [food_id], [unifood_menu_id], [item_name], [unit_price], [quantity], [subtotal], [special_notes]
) VALUES
('UF-403', 'F03', 3, 'Crispy Kaya Butter Toast & Eggs', 5.20,  1,  5.20, NULL),
('UF-403', 'F01', 1, 'Nasi Lemak Ayam Berempah',        8.50,  1,  8.50, NULL),
('UF-850', 'F08', 8, 'Nasi Putih Ayam Buttermilk',      7.00, 13, 91.00, NULL),
('UF-965', 'F01', 1, 'Nasi Lemak Ayam Berempah',        8.50,  4, 34.00, NULL),
('UF-530', 'F08', 8, 'Nasi Putih Ayam Buttermilk',      7.00,  3, 21.00, NULL);
GO
