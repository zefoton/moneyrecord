#!/usr/bin/env python3
import re
import sqlite3
import uuid
import sys
from datetime import datetime

SQL_FILE = 'moneyrecord (2).sql'
DB_FILE = 'database/database.sqlite'

def parse_sql_file():
    with open(SQL_FILE, 'r', encoding='utf-8', errors='ignore') as f:
        sql = f.read()

    def get_inserts(tbl):
        matches = re.findall(r'INSERT INTO \`' + tbl + r'\` \(([^\)]*)\) VALUES\s*(.*?);', sql, re.DOTALL)
        rows = []
        for cols_str, vals_str in matches:
            cols = [c.strip().strip('`') for c in cols_str.split(',')]
            tuples = []
            in_str = False
            str_char = None
            escape = False
            paren_depth = 0
            current_tup = []
            current_val = []
            for ch in vals_str:
                if escape:
                    current_val.append(ch)
                    escape = False
                    continue
                if ch == '\\':
                    escape = True
                    continue
                if in_str:
                    if ch == str_char:
                        in_str = False
                    else:
                        current_val.append(ch)
                else:
                    if ch in ("'", '"'):
                        in_str = True
                        str_char = ch
                    elif ch == '(':
                        paren_depth += 1
                        if paren_depth == 1:
                            current_tup = []
                            current_val = []
                    elif ch == ')':
                        paren_depth -= 1
                        if paren_depth == 0:
                            val = ''.join(current_val).strip()
                            current_tup.append(val)
                            tuples.append(current_tup)
                    elif ch == ',' and paren_depth == 1:
                        val = ''.join(current_val).strip()
                        current_tup.append(val)
                        current_val = []
                    else:
                        current_val.append(ch)
            for t in tuples:
                row_dict = {}
                for i, c in enumerate(cols):
                    if i < len(t):
                        v = t[i]
                        if v == 'NULL':
                            v = None
                        elif isinstance(v, str) and (v.startswith("'") and v.endswith("'")):
                            v = v[1:-1]
                        row_dict[c] = v
                rows.append(row_dict)
        return rows

    print("▸ Parsing tables from SQL dump...")
    users = get_inserts('users')
    assets = get_inserts('assets')
    categories = get_inserts('categories')
    transactions = get_inserts('transactions')
    budgets = get_inserts('user_budget_settings')
    secure_map = get_inserts('secure_id_map')

    print(f"✓ Users: {len(users)}, Assets: {len(assets)}, Categories: {len(categories)}, Transactions: {len(transactions)}, Budgets: {len(budgets)}, Secure Maps: {len(secure_map)}")
    return users, assets, categories, transactions, budgets, secure_map

def migrate():
    users_data, assets_data, categories_data, transactions_data, budgets_data, secure_map_data = parse_sql_file()

    # Build mapping for table + int_id -> uuid
    id_map = {}
    for sm in secure_map_data:
        t_name = sm.get('table_name')
        orig_id = str(sm.get('original_id'))
        sec_id = sm.get('secure_id')
        if t_name and orig_id and sec_id:
            id_map[(t_name, orig_id)] = sec_id

    def get_uuid(tbl, orig_id):
        orig_id_str = str(orig_id)
        if (tbl, orig_id_str) in id_map:
            return id_map[(tbl, orig_id_str)]
        # Deterministic UUID5 so it's repeatable
        gen_id = str(uuid.uuid5(uuid.NAMESPACE_DNS, f"mr-{tbl}-{orig_id_str}"))
        id_map[(tbl, orig_id_str)] = gen_id
        return gen_id

    conn = sqlite3.connect(DB_FILE)
    cursor = conn.cursor()

    # Disable foreign keys temporarily during data replacement
    cursor.execute("PRAGMA foreign_keys = OFF;")

    print("▸ Clearing old dummy records...")
    cursor.execute("DELETE FROM transactions;")
    cursor.execute("DELETE FROM assets;")
    cursor.execute("DELETE FROM categories;")
    cursor.execute("DELETE FROM budget_settings;")
    cursor.execute("DELETE FROM contacts;")
    cursor.execute("DELETE FROM debts;")
    cursor.execute("DELETE FROM debt_payments;")
    # Delete non-admin dummy users
    cursor.execute("DELETE FROM users WHERE email NOT IN ('admin@example.com', 'test@example.com');")

    now_str = datetime.now().strftime('%Y-%m-%d %H:%M:%S')

    print("▸ Importing real users...")
    user_inserted = 0
    for u in users_data:
        uid = str(u['id'])
        u_uuid = get_uuid('users', uid)
        nama = u.get('nama_lengkap') or u.get('username') or 'Pengguna'
        username = u.get('username') or f"user_{uid}"
        email = u.get('email')
        phone = u.get('no_tlpn')
        password = u.get('password')
        created_at = u.get('created_at') or now_str
        updated_at = created_at

        # Founder / Nafiurohman gets superadmin
        if username == 'nafiurohman' or email == 'coder.amatir@gmail.com' or uid == '4':
            role = 'superadmin'
        else:
            role = 'user'

        # If user already exists by email/username, update it
        cursor.execute("SELECT id FROM users WHERE email = ? OR username = ?", (email, username))
        existing = cursor.fetchone()
        if existing:
            u_uuid = existing[0]
            id_map[('users', uid)] = u_uuid
            cursor.execute("""
                UPDATE users SET
                    nama_lengkap = ?,
                    no_tlpn = ?,
                    password = ?,
                    role = ?,
                    email_verified_at = COALESCE(email_verified_at, ?),
                    onboarding_completed_at = COALESCE(onboarding_completed_at, ?)
                WHERE id = ?
            """, (nama, phone, password, role, created_at, created_at, u_uuid))
        else:
            cursor.execute("""
                INSERT INTO users (
                    id, nama_lengkap, username, email, no_tlpn, password,
                    email_verified_at, onboarding_completed_at, is_suspended,
                    role, created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?)
            """, (u_uuid, nama, username, email, phone, password, created_at, created_at, role, created_at, updated_at))
            user_inserted += 1

    print(f"✓ Users processed: {len(users_data)} (inserted {user_inserted})")

    print("▸ Importing real assets...")
    asset_inserted = 0
    for a in assets_data:
        aid = str(a['id'])
        a_uuid = get_uuid('assets', aid)
        user_uuid = get_uuid('users', str(a['user_id']))
        name = a.get('name') or 'Aset'
        balance = float(a.get('balance') or 0.0)
        a_type = a.get('type') or 'cash'
        if a_type not in ('cash', 'bank', 'investment', 'other'):
            a_type = 'cash'
        display_order = int(a.get('display_order') or 0)
        created_at = a.get('created_at') or now_str
        updated_at = created_at

        cursor.execute("""
            INSERT INTO assets (id, user_id, name, balance, type, display_order, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        """, (a_uuid, user_uuid, name, balance, a_type, display_order, created_at, updated_at))
        asset_inserted += 1
    print(f"✓ Assets inserted: {asset_inserted}")

    print("▸ Importing real categories...")
    cat_inserted = 0
    # Keep track of (user_uuid, name, type) to avoid any potential duplicate constraint violation
    seen_cats = {}
    for c in categories_data:
        cid = str(c['id'])
        c_uuid = get_uuid('categories', cid)
        user_uuid = get_uuid('users', str(c['user_id']))
        name = (c.get('name') or 'Kategori').strip()
        c_type = c.get('type') or 'expense'
        if c_type not in ('income', 'expense'):
            c_type = 'expense'
        display_order = int(c.get('display_order') or 0)
        created_at = c.get('created_at') or now_str
        updated_at = created_at

        cat_key = (user_uuid, name.lower(), c_type)
        if cat_key in seen_cats:
            # Map duplicate id to existing cat uuid
            id_map[('categories', cid)] = seen_cats[cat_key]
            continue

        seen_cats[cat_key] = c_uuid
        cursor.execute("""
            INSERT INTO categories (id, user_id, name, type, display_order, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        """, (c_uuid, user_uuid, name, c_type, display_order, created_at, updated_at))
        cat_inserted += 1
    print(f"✓ Categories inserted: {cat_inserted}")

    print("▸ Importing real transactions...")
    trx_inserted = 0
    for t in transactions_data:
        tid = str(t['id'])
        t_uuid = get_uuid('transactions', tid)
        user_uuid = get_uuid('users', str(t['user_id']))
        t_type = t.get('type') or 'expense'
        if t_type not in ('income', 'expense', 'transfer'):
            t_type = 'expense'
        t_date = t.get('date') or now_str[:10]
        amount = float(t.get('amount') or 0.0)

        cid = t.get('category_id')
        cat_uuid = None
        if cid and str(cid) != '0' and ('categories', str(cid)) in id_map:
            cat_uuid = id_map[('categories', str(cid))]

        aid = str(t.get('asset_id'))
        asset_uuid = get_uuid('assets', aid)

        to_aid = t.get('to_asset_id')
        to_asset_uuid = None
        if to_aid and str(to_aid) != '0' and ('assets', str(to_aid)) in id_map:
            to_asset_uuid = id_map[('assets', str(to_aid))]

        desc = t.get('description')
        notes = t.get('notes')
        image = t.get('image_path')
        created_at = t.get('created_at') or now_str
        updated_at = t.get('updated_at') or created_at

        cursor.execute("""
            INSERT INTO transactions (
                id, user_id, type, date, amount, category_id,
                asset_id, to_asset_id, description, notes, image_path,
                created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        """, (t_uuid, user_uuid, t_type, t_date, amount, cat_uuid, asset_uuid, to_asset_uuid, desc, notes, image, created_at, updated_at))
        trx_inserted += 1
    print(f"✓ Transactions inserted: {trx_inserted}")

    print("▸ Importing real budget settings...")
    cursor.execute("SELECT id FROM users")
    valid_user_uuids = set(r[0] for r in cursor.fetchall())

    budget_inserted = 0
    processed_budget_users = set()
    for b in budgets_data:
        uid = str(b['user_id'])
        user_uuid = get_uuid('users', uid)
        if user_uuid not in valid_user_uuids:
            continue
        b_uuid = str(uuid.uuid5(uuid.NAMESPACE_DNS, f"mr-budget-{uid}"))
        exp_limit_en = 1 if str(b.get('expense_limit_enabled')) in ('1', 'true', 'True') else 0
        exp_limit = float(b.get('expense_limit') or 0.0)
        inc_target_en = 1 if str(b.get('income_target_enabled')) in ('1', 'true', 'True') else 0
        inc_target = float(b.get('income_target') or 0.0)
        created_at = b.get('created_at') or now_str
        updated_at = b.get('updated_at') or created_at

        cursor.execute("""
            INSERT OR REPLACE INTO budget_settings (
                id, user_id, expense_limit_enabled, expense_limit,
                income_target_enabled, income_target, created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        """, (b_uuid, user_uuid, exp_limit_en, exp_limit, inc_target_en, inc_target, created_at, updated_at))
        processed_budget_users.add(user_uuid)
        budget_inserted += 1

    # Also check users table for budget fields if not already imported
    for u in users_data:
        uid = str(u['id'])
        user_uuid = get_uuid('users', uid)
        if user_uuid not in processed_budget_users:
            exp_limit_en = 1 if str(u.get('expense_limit_enabled')) in ('1', 'true') else 0
            exp_limit = float(u.get('expense_limit') or 0.0)
            inc_target_en = 1 if str(u.get('income_target_enabled')) in ('1', 'true') else 0
            inc_target = float(u.get('income_target') or 0.0)
            if exp_limit_en or inc_target_en or exp_limit > 0 or inc_target > 0:
                b_uuid = str(uuid.uuid5(uuid.NAMESPACE_DNS, f"mr-budget-{uid}"))
                cursor.execute("""
                    INSERT OR REPLACE INTO budget_settings (
                        id, user_id, expense_limit_enabled, expense_limit,
                        income_target_enabled, income_target, created_at, updated_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                """, (b_uuid, user_uuid, exp_limit_en, exp_limit, inc_target_en, inc_target, now_str, now_str))
                budget_inserted += 1

    print(f"✓ Budget settings inserted: {budget_inserted}")

    # Re-enable foreign keys and commit
    cursor.execute("PRAGMA foreign_keys = ON;")
    conn.commit()

    # Integrity check
    cursor.execute("PRAGMA foreign_key_check;")
    fk_errors = cursor.fetchall()
    if fk_errors:
        print(f"✗ Foreign key check found {len(fk_errors)} errors:", fk_errors[:5])
    else:
        print("✓ PRAGMA foreign_key_check: 0 errors (100% integrity valid)")

    # Verify counts
    for tbl in ('users', 'assets', 'categories', 'transactions', 'budget_settings'):
        cursor.execute(f"SELECT COUNT(*) FROM {tbl}")
        print(f"  Count {tbl}: {cursor.fetchone()[0]}")

    conn.close()
    print("✓ Real data migration completed successfully!")

if __name__ == '__main__':
    migrate()
