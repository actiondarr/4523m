# Premium Living — Data Dictionary

**Project:** ITP4523M Group 12 — Premium Living Furniture Ordering System  
**Database:** `projectDB` (MySQL / InnoDB, `utf8mb4_general_ci`, timezone `+08:00`)  
**Source schema:** `CreateProjectDB.sql`  
**Last updated:** June 2026

---

## 1. Overview

The database supports customer ordering, staff order management, furniture catalogues, and raw-material inventory. There are **7 tables** in a star-like relational model:

| Table | Purpose |
|-------|---------|
| `Customers` | Registered customer accounts |
| `Staffs` | Staff / administrator accounts |
| `Furnitures` | Product catalogue |
| `Materials` | Raw material inventory |
| `FurnitureMaterials` | Bill of materials (BOM) per furniture item |
| `Orders` | Customer orders (header) |
| `OrderFurnitures` | Line items linking orders to furniture |

---

## 2. Display Codes (Application Layer)

These codes are **not stored** in the database; they are formatted in PHP for display only.

| Entity | Format | Example |
|--------|--------|---------|
| Order | `ORD-` + 4-digit zero-padded `oid` | `ORD-0001` |
| Customer | `CUST-` + 4-digit zero-padded `cid` | `CUST-0001` |
| Furniture | `FURN-` + 3-digit zero-padded `fid` | `FURN-001` |

---

## 3. Table Definitions

### 3.1 Materials

Stores raw materials used to manufacture furniture.

| Column | Data Type | Null | Default | Key | Description |
|--------|-----------|------|---------|-----|-------------|
| `mid` | INT | NO | AUTO_INCREMENT | PK | Material ID (surrogate key) |
| `mname` | VARCHAR(255) | NO | — | | Material name (e.g. Oak Wood Plank) |
| `mqty` | INT | NO | 0 | | **Available quantity** — stock not yet allocated to active orders |
| `munit` | VARCHAR(50) | NO | — | | Unit of measure (e.g. `pcs`, `meter`, `block`) |

**Business rules (application):**

- **Available Qty** = `mqty` (stored value).
- **Physical Qty** = `mqty` + **Used Qty**, where Used Qty is the sum of `(pmqty × order line qty)` for all order lines whose parent order status is **not** Rejected (3) or Delivered (4).
- When an order is placed or re-approved, `mqty` is decreased by required material amounts.
- When an order is cancelled (deleted) or set to Rejected, material quantities are restored to `mqty`.

---

### 3.2 Customers

Registered customer login and profile data.

| Column | Data Type | Null | Default | Key | Description |
|--------|-----------|------|---------|-----|-------------|
| `cid` | INT | NO | AUTO_INCREMENT | PK | Customer ID |
| `cname` | VARCHAR(255) | NO | — | | Login username (unique in practice) |
| `cpassword` | VARCHAR(255) | NO | — | | Login password (plain text in demo) |
| `cfirstname` | VARCHAR(100) | YES | NULL | | Given name |
| `clastname` | VARCHAR(100) | YES | NULL | | Family name |
| `cemail` | VARCHAR(255) | YES | NULL | | Email address |
| `ctel` | VARCHAR(20) | NO | — | | Contact telephone |
| `caddr` | VARCHAR(255) | NO | — | | Default delivery / billing address |
| `company` | VARCHAR(255) | YES | NULL | | Company name (optional) |

**Display:** Contact name = `cfirstname` + space + `clastname` when both present; otherwise `cname`.

---

### 3.3 Furnitures

Furniture products available for purchase.

| Column | Data Type | Null | Default | Key | Description |
|--------|-----------|------|---------|-----|-------------|
| `fid` | INT | NO | AUTO_INCREMENT | PK | Furniture ID |
| `fname` | VARCHAR(255) | NO | — | | Product name |
| `fdesc` | VARCHAR(255) | NO | — | | Short product description |
| `fprice` | DECIMAL(10,2) | NO | — | | Unit price (HKD) |
| `fimage` | VARCHAR(255) | YES | NULL | | Relative path to product image (e.g. `images/chair.png`) |

---

### 3.4 Staffs

Staff and administrator accounts.

| Column | Data Type | Null | Default | Key | Description |
|--------|-----------|------|---------|-----|-------------|
| `sid` | INT | NO | AUTO_INCREMENT | PK | Staff ID |
| `spassword` | VARCHAR(255) | NO | — | | Login password (plain text in demo) |
| `sname` | VARCHAR(255) | NO | — | | Display / login name |
| `srole` | VARCHAR(50) | NO | — | | Role label (e.g. `Administrator`) |
| `stel` | VARCHAR(20) | NO | — | | Contact telephone |

---

### 3.5 Orders

Order header — one row per customer order.

| Column | Data Type | Null | Default | Key | Description |
|--------|-----------|------|---------|-----|-------------|
| `oid` | INT | NO | AUTO_INCREMENT | PK | Order ID |
| `odate` | DATETIME | NO | CURRENT_TIMESTAMP | | Date and time the order was placed |
| `ototalamount` | DECIMAL(10,2) | NO | — | | Grand total (furniture subtotal + delivery fee + payment surcharge) |
| `cid` | INT | NO | — | FK → `Customers(cid)` | Customer who placed the order |
| `odeliverydate` | DATETIME | YES | NULL | | **Confirmed** delivery date/time (set by staff when Approved; NULL while Open) |
| `oexpecteddeliverydate` | DATETIME | NO | — | | **Expected** delivery date/time (calculated at checkout from delivery option) |
| `odeliveraddress` | TEXT | NO | — | | Delivery address for this order |
| `odeliveryoption` | VARCHAR(20) | NO | `'free'` | | Delivery speed option (see §4.1) |
| `opaymentmethod` | VARCHAR(20) | NO | `'bank'` | | Payment method (see §4.2) |
| `ostatus` | INT | NO | 1 | | Order status code (see §4.3) |

**Delivery date semantics:**

- `oexpecteddeliverydate` — customer-facing expected date at checkout.
- `odeliverydate` — staff-confirmed date after approval; used for cancellation window checks when present.

---

### 3.6 OrderFurnitures

Order line items — furniture products and quantities per order.

| Column | Data Type | Null | Default | Key | Description |
|--------|-----------|------|---------|-----|-------------|
| `oid` | INT | NO | — | PK, FK → `Orders(oid)` | Order ID |
| `fid` | INT | NO | — | PK, FK → `Furnitures(fid)` | Furniture ID |
| `oqty` | INT | NO | — | | Quantity ordered |

**Composite primary key:** (`fid`, `oid`) — one row per furniture type per order.

---

### 3.7 FurnitureMaterials

Bill of materials — how much of each material is required to build one unit of furniture.

| Column | Data Type | Null | Default | Key | Description |
|--------|-----------|------|---------|-----|-------------|
| `fid` | INT | NO | — | PK, FK → `Furnitures(fid)` | Furniture ID |
| `mid` | INT | NO | — | PK, FK → `Materials(mid)` | Material ID |
| `pmqty` | INT | NO | — | | Quantity of material `mid` required per **one** unit of furniture `fid` |

**Composite primary key:** (`fid`, `mid`).

**Material consumption per order line:** `pmqty × oqty`.

---

## 4. Coded Values (Enumerations)

### 4.1 Delivery Option (`odeliveryoption`)

| Stored Value | UI Label | Delivery Fee (HKD) | Lead Days (backend) |
|--------------|----------|--------------------|---------------------|
| `free` | Free Delivery (4–7 working days) | 0 | 5 |
| `standard` | Standard (2–3 working days) | 30 | 3 |
| `express` | Express (Next Working Day) | 150 | 1 |

Lead days are added to the order date to compute `oexpecteddeliverydate` at checkout.

**Cancellation rule:** Express orders cannot be cancelled by the customer. Standard/Free orders can be cancelled only if more than **2 calendar days** remain before the relevant delivery date.

---

### 4.2 Payment Method (`opaymentmethod`)

| Stored Value | UI Label | Surcharge |
|--------------|----------|-----------|
| `bank` | Bank Transfer | None |
| `cod` | Cash on Delivery | 2% of furniture subtotal (rounded) |

---

### 4.3 Order Status (`ostatus`)

| Code | Label | Description |
|------|-------|-------------|
| 1 | Open | New order; awaiting staff review. `odeliverydate` is typically NULL. |
| 2 | Approved | Staff approved; `odeliverydate` set. Materials remain allocated. |
| 3 | Rejected | Staff rejected; materials restored to inventory. Customer cannot cancel. |
| 4 | Delivered | Order fulfilled and delivered. |
| 5 | Cancelled | Defined in code map; customer cancellation in this system **deletes** the order row and restores materials (hard delete). |

---

## 5. Entity Relationship Summary

```
Customers (1) ──< Orders (M)
Orders (1) ──< OrderFurnitures (M) >── (1) Furnitures
Furnitures (1) ──< FurnitureMaterials (M) >── (1) Materials
Staffs — standalone (no FK to other tables)
```

| Relationship | Cardinality | FK Column |
|--------------|-------------|-----------|
| Customer → Order | 1 : M | `Orders.cid` |
| Order → OrderFurniture | 1 : M | `OrderFurnitures.oid` |
| Furniture → OrderFurniture | 1 : M | `OrderFurnitures.fid` |
| Furniture → FurnitureMaterial | 1 : M | `FurnitureMaterials.fid` |
| Material → FurnitureMaterial | 1 : M | `FurnitureMaterials.mid` |

---

## 6. Sample Data (Seed Records)

| Table | Count | Notes |
|-------|-------|-------|
| Materials | 4 | Oak Wood Plank, Steel Tube, Fabric Cloth, High Density Foam |
| Customers | 2 | `taiman` / `siuming` |
| Furnitures | 6 | Chair, table, sofa, wardrobe, bookshelf, bed frame |
| Staffs | 1 | Admin / Administrator |
| Orders | 2 | Order 1: Approved Standard; Order 2: Open Express |
| OrderFurnitures | 2 | Links orders to furniture lines |
| FurnitureMaterials | 9 | BOM entries across products |

---

## 7. Session Data (Not in Database)

| Key | Type | Description |
|-----|------|-------------|
| `$_SESSION['cart']` | Array | Temporary shopping cart before checkout (`fid` → quantity) |
| `$_SESSION['customer_id']` | INT | Logged-in customer `cid` |
| `$_SESSION['staff_id']` | INT | Logged-in staff `sid` |

---

## 8. Schema Change History

| Migration | Change |
|-----------|--------|
| `migrate_fix_orders.sql` | Added `cfirstname`, `clastname`, `cemail` to Customers; added `odeliveryoption`, `opaymentmethod` to Orders |
| `migrate_expected_delivery.sql` | Added `oexpecteddeliverydate`; made `odeliverydate` nullable |

Fresh installs should use `CreateProjectDB.sql`, which already includes all columns above.
