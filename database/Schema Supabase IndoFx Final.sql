-- Struktur Table IndoFx

CREATE TABLE public.categories (
  id bigint NOT NULL DEFAULT nextval('categories_id_seq'::regclass),
  public_id uuid NOT NULL DEFAULT gen_random_uuid() UNIQUE,
  name character varying NOT NULL,
  slug character varying NOT NULL UNIQUE,
  created_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP,
  updated_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP,
  description text NOT NULL DEFAULT ''::text,
  icon character varying NOT NULL DEFAULT 'bi-tags'::character varying,
  CONSTRAINT categories_pkey PRIMARY KEY (id)
);
CREATE TABLE public.users (
  id bigint NOT NULL DEFAULT nextval('users_id_seq'::regclass),
  public_id uuid NOT NULL DEFAULT gen_random_uuid() UNIQUE,
  email character varying NOT NULL UNIQUE,
  password character varying NOT NULL,
  remember_token character varying DEFAULT NULL::character varying,
  created_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP,
  updated_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP,
  role USER-DEFINED DEFAULT 'buyer'::user_role,
  is_active boolean NOT NULL DEFAULT true,
  CONSTRAINT users_pkey PRIMARY KEY (id)
);
CREATE TABLE public.assets (
  id bigint NOT NULL DEFAULT nextval('assets_id_seq'::regclass),
  public_id uuid NOT NULL DEFAULT gen_random_uuid() UNIQUE,
  seller_id bigint NOT NULL,
  category_id bigint NOT NULL,
  title character varying NOT NULL,
  slug character varying NOT NULL UNIQUE,
  description character varying NOT NULL,
  how_to_use character varying DEFAULT NULL::character varying,
  price integer NOT NULL,
  render_pipeline character varying NOT NULL,
  unity_version character varying NOT NULL,
  status character varying NOT NULL,
  preview_video_url character varying DEFAULT NULL::character varying,
  created_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP,
  updated_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP,
  deleted_at timestamp with time zone,
  download_count integer NOT NULL DEFAULT 0,
  lisensi character varying DEFAULT 'MIT'::character varying,
  reject_reason text,
  reviewed_by bigint,
  reviewed_at timestamp with time zone,
  CONSTRAINT assets_pkey PRIMARY KEY (id),
  CONSTRAINT fk_assets_seller FOREIGN KEY (seller_id) REFERENCES public.users(id),
  CONSTRAINT fk_assets_category FOREIGN KEY (category_id) REFERENCES public.categories(id),
  CONSTRAINT assets_reviewed_by_fkey FOREIGN KEY (reviewed_by) REFERENCES public.users(id)
);
CREATE TABLE public.asset_files (
  id bigint NOT NULL DEFAULT nextval('asset_files_id_seq'::regclass),
  public_id uuid NOT NULL DEFAULT gen_random_uuid() UNIQUE,
  asset_id bigint NOT NULL,
  file_path character varying NOT NULL,
  original_name character varying NOT NULL,
  mime_type character varying NOT NULL,
  extension character varying NOT NULL,
  file_size integer NOT NULL,
  version character varying NOT NULL,
  created_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP,
  updated_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP,
  changelog text,
  CONSTRAINT asset_files_pkey PRIMARY KEY (id),
  CONSTRAINT fk_asset_files_asset FOREIGN KEY (asset_id) REFERENCES public.assets(id)
);
CREATE TABLE public.asset_images (
  id bigint NOT NULL DEFAULT nextval('asset_images_id_seq'::regclass),
  public_id uuid NOT NULL DEFAULT gen_random_uuid() UNIQUE,
  asset_id bigint NOT NULL,
  image_path character varying NOT NULL,
  sort_order integer NOT NULL DEFAULT 1,
  created_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP,
  updated_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT asset_images_pkey PRIMARY KEY (id),
  CONSTRAINT fk_asset_images_asset FOREIGN KEY (asset_id) REFERENCES public.assets(id)
);
CREATE TABLE public.transactions (
  id bigint NOT NULL DEFAULT nextval('transactions_id_seq'::regclass),
  public_id uuid NOT NULL DEFAULT gen_random_uuid() UNIQUE,
  buyer_id bigint NOT NULL,
  invoice_number character varying NOT NULL UNIQUE,
  amount integer NOT NULL,
  payment_type character varying DEFAULT NULL::character varying,
  status character varying NOT NULL,
  midtrans_transaction_id character varying DEFAULT NULL::character varying,
  paid_at timestamp with time zone,
  created_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP,
  updated_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT transactions_pkey PRIMARY KEY (id),
  CONSTRAINT fk_transactions_buyer FOREIGN KEY (buyer_id) REFERENCES public.users(id)
);
CREATE TABLE public.entitlements (
  id bigint NOT NULL DEFAULT nextval('entitlements_id_seq'::regclass),
  public_id uuid NOT NULL DEFAULT gen_random_uuid() UNIQUE,
  user_id bigint NOT NULL,
  asset_id bigint NOT NULL,
  transaction_id bigint,
  source character varying NOT NULL,
  granted_at timestamp with time zone NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP,
  updated_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT entitlements_pkey PRIMARY KEY (id),
  CONSTRAINT fk_entitlements_user FOREIGN KEY (user_id) REFERENCES public.users(id),
  CONSTRAINT fk_entitlements_asset FOREIGN KEY (asset_id) REFERENCES public.assets(id),
  CONSTRAINT fk_entitlements_transaction FOREIGN KEY (transaction_id) REFERENCES public.transactions(id)
);
CREATE TABLE public.download_logs (
  id bigint NOT NULL DEFAULT nextval('download_logs_id_seq'::regclass),
  public_id uuid NOT NULL DEFAULT gen_random_uuid() UNIQUE,
  entitlement_id bigint NOT NULL,
  ip_address character varying NOT NULL,
  downloaded_at timestamp with time zone NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT download_logs_pkey PRIMARY KEY (id),
  CONSTRAINT fk_download_logs_entitlement FOREIGN KEY (entitlement_id) REFERENCES public.entitlements(id)
);
CREATE TABLE public.seller_profiles (
  user_id bigint NOT NULL,
  store_name character varying NOT NULL,
  address character varying,
  reason character varying,
  website_url character varying,
  payout_number character varying,
  payout_account_name character varying,
  created_at timestamp with time zone NOT NULL DEFAULT now(),
  updated_at timestamp with time zone NOT NULL DEFAULT now(),
  portfolio_url character varying,
  sample_asset_path character varying,
  sample_asset_desc text,
  status character varying DEFAULT 'pending'::character varying,
  reject_reason text,
  reviewed_by bigint,
  reviewed_at timestamp with time zone,
  contact_email character varying,
  CONSTRAINT seller_profiles_pkey PRIMARY KEY (user_id),
  CONSTRAINT seller_profiles_user_id_fkey FOREIGN KEY (user_id) REFERENCES public.users(id),
  CONSTRAINT seller_profiles_reviewed_by_fkey FOREIGN KEY (reviewed_by) REFERENCES public.users(id)
);
CREATE TABLE public.user_profiles (
  user_id bigint NOT NULL,
  name character varying NOT NULL,
  bio character varying DEFAULT NULL::character varying,
  created_at timestamp with time zone DEFAULT now(),
  updated_at timestamp with time zone DEFAULT now(),
  CONSTRAINT user_profiles_pkey PRIMARY KEY (user_id),
  CONSTRAINT user_profiles_user_id_fkey FOREIGN KEY (user_id) REFERENCES public.users(id)
);
CREATE TABLE public.cart_items (
  id integer NOT NULL DEFAULT nextval('cart_items_id_seq'::regclass),
  user_id bigint NOT NULL,
  asset_id bigint NOT NULL,
  added_at timestamp with time zone DEFAULT now(),
  CONSTRAINT cart_items_pkey PRIMARY KEY (id),
  CONSTRAINT cart_items_user_id_fkey FOREIGN KEY (user_id) REFERENCES public.users(id),
  CONSTRAINT cart_items_asset_id_fkey FOREIGN KEY (asset_id) REFERENCES public.assets(id)
);
CREATE TABLE public.transaction_details (
  id bigint GENERATED ALWAYS AS IDENTITY NOT NULL,
  transaction_id bigint NOT NULL,
  asset_id bigint NOT NULL,
  price integer NOT NULL,
  created_at timestamp with time zone DEFAULT now(),
  updated_at timestamp with time zone DEFAULT now(),
  CONSTRAINT transaction_details_pkey PRIMARY KEY (id),
  CONSTRAINT fk_transaction FOREIGN KEY (transaction_id) REFERENCES public.transactions(id),
  CONSTRAINT fk_asset FOREIGN KEY (asset_id) REFERENCES public.assets(id)
);
CREATE TABLE public.reviews (
  id bigint GENERATED ALWAYS AS IDENTITY NOT NULL,
  public_id uuid NOT NULL DEFAULT gen_random_uuid(),
  user_id bigint NOT NULL,
  asset_id bigint NOT NULL,
  rating smallint NOT NULL CHECK (rating >= 1 AND rating <= 5),
  title character varying,
  comment text NOT NULL,
  created_at timestamp with time zone DEFAULT now(),
  updated_at timestamp with time zone DEFAULT now(),
  CONSTRAINT reviews_pkey PRIMARY KEY (id),
  CONSTRAINT reviews_user_id_fkey FOREIGN KEY (user_id) REFERENCES public.users(id),
  CONSTRAINT reviews_asset_id_fkey FOREIGN KEY (asset_id) REFERENCES public.assets(id)
);
CREATE TABLE public.payout_requests (
  id bigint NOT NULL DEFAULT nextval('payout_requests_id_seq'::regclass),
  seller_id bigint NOT NULL,
  withdrawal_code character varying NOT NULL UNIQUE,
  bank_name character varying NOT NULL,
  account_number character varying NOT NULL,
  account_holder character varying NOT NULL,
  amount numeric NOT NULL,
  admin_fee numeric NOT NULL DEFAULT 5000,
  status character varying NOT NULL DEFAULT 'pending'::character varying,
  reference_number character varying,
  reject_reason text,
  proof_image_url text,
  processed_at timestamp with time zone,
  created_at timestamp with time zone NOT NULL DEFAULT now(),
  updated_at timestamp with time zone NOT NULL DEFAULT now(),
  ref_number text,
  proof_file_path text,
  proof_file_name text,
  reviewed_by bigint,
  reviewed_at timestamp with time zone,
  CONSTRAINT payout_requests_pkey PRIMARY KEY (id),
  CONSTRAINT payout_requests_seller_id_fkey FOREIGN KEY (seller_id) REFERENCES public.users(id),
  CONSTRAINT payout_requests_reviewed_by_fkey FOREIGN KEY (reviewed_by) REFERENCES public.users(id)
);
CREATE TABLE public.platform_settings (
  setting_key character varying NOT NULL,
  setting_value text NOT NULL,
  updated_by bigint,
  updated_at timestamp with time zone NOT NULL DEFAULT now(),
  CONSTRAINT platform_settings_pkey PRIMARY KEY (setting_key),
  CONSTRAINT platform_settings_updated_by_fkey FOREIGN KEY (updated_by) REFERENCES public.users(id)
);
CREATE TABLE public.platform_fee_logs (
  id bigint GENERATED ALWAYS AS IDENTITY NOT NULL,
  commission_percent numeric NOT NULL,
  note text NOT NULL,
  changed_by bigint,
  created_at timestamp with time zone NOT NULL DEFAULT now(),
  CONSTRAINT platform_fee_logs_pkey PRIMARY KEY (id),
  CONSTRAINT platform_fee_logs_changed_by_fkey FOREIGN KEY (changed_by) REFERENCES public.users(id)
);

-- 1. Hapus data duplikat (user_id, asset_id) jika sempat terisi sebelumnya
DELETE FROM public.entitlements a
USING public.entitlements b
WHERE a.id > b.id
  AND a.user_id = b.user_id
  AND a.asset_id = b.asset_id;

-- 2. Buat Unique Index pada pasangan (user_id, asset_id) agar ON CONFLICT berjalan normal
CREATE UNIQUE INDEX IF NOT EXISTS uidx_entitlements_user_asset
ON public.entitlements (user_id, asset_id);

-- 3. (Opsional) Sekalian amankan tabel cart_items agar item keranjang tidak ganda
CREATE UNIQUE INDEX IF NOT EXISTS uidx_cart_items_user_asset
ON public.cart_items (user_id, asset_id);

-- ============================================================================
-- 1. INDEX & FULL-TEXT SEARCH (FTS)
-- ============================================================================

-- A. B-Tree & Composite Indexes untuk mempercepat JOIN, FILTER, dan ORDER BY
CREATE INDEX IF NOT EXISTS idx_assets_status_deleted ON public.assets (status, deleted_at);
CREATE INDEX IF NOT EXISTS idx_assets_category_id ON public.assets (category_id);
CREATE INDEX IF NOT EXISTS idx_assets_seller_id ON public.assets (seller_id);
CREATE INDEX IF NOT EXISTS idx_assets_created_at ON public.assets (created_at DESC);
CREATE INDEX IF NOT EXISTS idx_asset_images_asset_sort ON public.asset_images (asset_id, sort_order, id);
CREATE INDEX IF NOT EXISTS idx_asset_files_asset_created ON public.asset_files (asset_id, created_at DESC, id DESC);
CREATE INDEX IF NOT EXISTS idx_entitlements_user_granted ON public.entitlements (user_id, granted_at DESC);
CREATE INDEX IF NOT EXISTS idx_cart_items_user_added ON public.cart_items (user_id, added_at DESC);
CREATE INDEX IF NOT EXISTS idx_transactions_buyer_created ON public.transactions (buyer_id, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_transactions_status ON public.transactions (status);
CREATE INDEX IF NOT EXISTS idx_reviews_asset_created ON public.reviews (asset_id, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_users_remember_token ON public.users (remember_token) WHERE remember_token IS NOT NULL;

-- B. GIN Indexes untuk Full-Text Search (FTS)
CREATE INDEX IF NOT EXISTS idx_assets_fts_gin
ON public.assets
USING GIN (to_tsvector('simple', COALESCE(title, '') || ' ' || COALESCE(description, '')));

CREATE INDEX IF NOT EXISTS idx_users_fts_gin
ON public.users
USING GIN (to_tsvector('simple', COALESCE(email, '')));

CREATE INDEX IF NOT EXISTS idx_user_profiles_fts_gin
ON public.user_profiles
USING GIN (to_tsvector('simple', COALESCE(name, '') || ' ' || COALESCE(bio, '')));

CREATE INDEX IF NOT EXISTS idx_seller_profiles_fts_gin
ON public.seller_profiles
USING GIN (to_tsvector('simple', COALESCE(store_name, '') || ' ' || COALESCE(contact_email, '')));

CREATE INDEX IF NOT EXISTS idx_transactions_fts_gin
ON public.transactions
USING GIN (to_tsvector('simple', COALESCE(invoice_number, '') || ' ' || COALESCE(midtrans_transaction_id, '')));

-- ============================================================================
-- 2. DATABASE VIEWS (Untuk seluruh Model)
-- ============================================================================

-- A. View Katalog Publik Aset (Dipakai oleh Asset.php & Cart.php)
CREATE OR REPLACE VIEW public.v_catalog_assets AS
SELECT
    a.id,
    a.public_id,
    a.seller_id,
    a.category_id,
    a.title,
    a.slug,
    a.description,
    a.how_to_use,
    a.price,
    a.render_pipeline,
    a.unity_version,
    a.status,
    a.preview_video_url,
    a.created_at,
    a.updated_at,
    a.deleted_at,
    a.download_count,
    a.lisensi,
    c.name AS category_name,
    c.slug AS category_slug,
    COALESCE(s.store_name, p.name, 'Kreator IndoFX') AS seller_name,
    u.public_id AS seller_public_id,
    (
        SELECT ai.image_path
        FROM public.asset_images ai
        WHERE ai.asset_id = a.id
        ORDER BY ai.sort_order ASC, ai.id ASC
        LIMIT 1
    ) AS thumbnail
FROM public.assets a
LEFT JOIN public.categories c ON a.category_id = c.id
LEFT JOIN public.user_profiles p ON a.seller_id = p.user_id
LEFT JOIN public.users u ON a.seller_id = u.id
LEFT JOIN public.seller_profiles s ON a.seller_id = s.user_id
WHERE LOWER(a.status) IN ('published', 'approved')
  AND a.deleted_at IS NULL
  AND (u.is_active IS NULL OR u.is_active = TRUE);

-- B. View Moderasi Aset Admin (Dipakai oleh Admin.php)
CREATE OR REPLACE VIEW public.v_admin_moderation_assets AS
SELECT
    a.id,
    a.public_id,
    a.slug,
    a.title,
    a.price,
    a.render_pipeline,
    a.unity_version,
    a.status::text AS status,
    a.deleted_at,
    a.created_at,
    a.category_id,
    COALESCE(c.name, 'Umum') AS category_name,
    COALESCE(sp.store_name, up.name, 'Studio Kreator') AS studio_name,
    af.original_name AS file_original_name,
    af.file_size AS file_size_bytes
FROM public.assets a
LEFT JOIN public.categories c ON a.category_id = c.id
LEFT JOIN public.seller_profiles sp ON a.seller_id = sp.user_id
LEFT JOIN public.user_profiles up ON a.seller_id = up.user_id
LEFT JOIN LATERAL (
    SELECT original_name, file_size
    FROM public.asset_files
    WHERE asset_id = a.id
    ORDER BY created_at DESC, id DESC
    LIMIT 1
) af ON TRUE;

-- C. View Profil Akun Terpadu (Dipakai oleh User.php & Admin.php)
CREATE OR REPLACE VIEW public.v_user_accounts AS
SELECT
    u.id,
    u.public_id,
    u.email,
    u.password,
    u.remember_token,
    u.role::text AS role,
    u.is_active,
    u.created_at,
    u.updated_at,
    p.name,
    COALESCE(NULLIF(TRIM(p.bio), ''), 'Halo saya adalah pengguna baru') AS bio,
    s.store_name,
    s.contact_email,
    s.address,
    s.reason,
    s.portfolio_url,
    s.website_url,
    s.sample_asset_path,
    s.sample_asset_desc,
    s.status AS seller_status,
    s.payout_number,
    s.payout_account_name,
    COALESCE(NULLIF(s.store_name, ''), NULLIF(p.name, ''), split_part(u.email, '@', 1)) AS display_name
FROM public.users u
LEFT JOIN public.user_profiles p ON u.id = p.user_id
LEFT JOIN public.seller_profiles s ON u.id = s.user_id;

-- D. View Library Pengguna (Dipakai oleh Library.php)
CREATE OR REPLACE VIEW public.v_user_library_assets AS
SELECT
    e.id AS entitlement_id,
    e.user_id,
    e.asset_id,
    e.transaction_id,
    e.source,
    e.granted_at,
    a.public_id AS asset_public_id,
    a.title,
    a.description,
    a.how_to_use,
    a.price,
    a.render_pipeline,
    a.unity_version,
    a.lisensi,
    c.name AS category_name,
    u.public_id AS seller_public_id,
    COALESCE(sp.store_name, up.name, 'Kreator IndoFX') AS creator_name,
    (
        SELECT ai.image_path
        FROM public.asset_images ai
        WHERE ai.asset_id = a.id
        ORDER BY ai.sort_order ASC, ai.id ASC
        LIMIT 1
    ) AS thumbnail,
    EXISTS (
        SELECT 1 FROM public.reviews r
        WHERE r.asset_id = a.id AND r.user_id = e.user_id
    ) AS is_reviewed
FROM public.entitlements e
INNER JOIN public.assets a ON e.asset_id = a.id
LEFT JOIN public.categories c ON a.category_id = c.id
LEFT JOIN public.users u ON a.seller_id = u.id
LEFT JOIN public.seller_profiles sp ON a.seller_id = sp.user_id
LEFT JOIN public.user_profiles up ON a.seller_id = up.user_id;

-- E. View Item Transaksi (Dipakai oleh Transaction.php)
CREATE OR REPLACE VIEW public.v_transaction_items AS
SELECT
    td.id AS detail_id,
    td.transaction_id,
    t.invoice_number,
    t.buyer_id,
    td.asset_id,
    td.price,
    a.title
FROM public.transaction_details td
INNER JOIN public.transactions t ON td.transaction_id = t.id
LEFT JOIN public.assets a ON td.asset_id = a.id;

-- ============================================================================
-- 3. TRIGGERS (Otomatisasi Integritas Data)
-- ============================================================================

-- A. Trigger: Otomatis tambah download_count di assets saat download_logs di-insert
CREATE OR REPLACE FUNCTION public.fn_increment_asset_download_count()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    UPDATE public.assets a
    SET download_count = COALESCE(a.download_count, 0) + 1
    FROM public.entitlements e
    WHERE e.id = NEW.entitlement_id
      AND a.id = e.asset_id;

    RETURN NEW;
END;
$$;

DROP TRIGGER IF EXISTS trg_download_logs_increment_count ON public.download_logs;
CREATE TRIGGER trg_download_logs_increment_count
AFTER INSERT ON public.download_logs
FOR EACH ROW
EXECUTE FUNCTION public.fn_increment_asset_download_count();

-- B. Trigger: Otomatis hapus item dari cart_items saat entitlement diberikan
CREATE OR REPLACE FUNCTION public.fn_cleanup_cart_on_entitlement()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    DELETE FROM public.cart_items
    WHERE user_id = NEW.user_id
      AND asset_id = NEW.asset_id;

    RETURN NEW;
END;
$$;

DROP TRIGGER IF EXISTS trg_entitlements_cleanup_cart ON public.entitlements;
CREATE TRIGGER trg_entitlements_cleanup_cart
AFTER INSERT ON public.entitlements
FOR EACH ROW
EXECUTE FUNCTION public.fn_cleanup_cart_on_entitlement();

-- C. Trigger: Otomatis perbarui updated_at pada tabel-tabel utama
CREATE OR REPLACE FUNCTION public.fn_set_updated_at()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    NEW.updated_at = NOW();
    RETURN NEW;
END;
$$;

DO $$
DECLARE
    t_name TEXT;
BEGIN
    FOREACH t_name IN ARRAY ARRAY[
        'assets', 'users', 'user_profiles', 'seller_profiles',
        'transactions', 'categories', 'payout_requests', 'reviews'
    ]
    LOOP
        EXECUTE format('DROP TRIGGER IF EXISTS trg_%I_set_updated_at ON public.%I;', t_name, t_name);
        EXECUTE format(
            'CREATE TRIGGER trg_%I_set_updated_at BEFORE UPDATE ON public.%I FOR EACH ROW EXECUTE FUNCTION public.fn_set_updated_at();',
            t_name, t_name
        );
    END LOOP;
END;
$$;

-- ============================================================================
-- 4. STORED PROCEDURES (Operasi Atomik Multi-Tabel)
-- ============================================================================

-- A. Stored Procedure Registrasi User Baru (Dipakai oleh User.php)
CREATE OR REPLACE PROCEDURE public.sp_register_user(
    IN p_name VARCHAR,
    IN p_email VARCHAR,
    IN p_password VARCHAR,
    IN p_role VARCHAR DEFAULT 'buyer'
)
LANGUAGE plpgsql
AS $$
DECLARE
    v_user_id BIGINT;
BEGIN
    INSERT INTO public.users (email, password, role, is_active, created_at, updated_at)
    VALUES (p_email, p_password, p_role::user_role, TRUE, NOW(), NOW())
    RETURNING id INTO v_user_id;

    INSERT INTO public.user_profiles (user_id, name, bio, created_at, updated_at)
    VALUES (v_user_id, p_name, 'Halo saya adalah pengguna baru', NOW(), NOW());
END;
$$;

-- B. Stored Procedure Pelunasan Transaksi + Grant Library + Bersih Cart (Dipakai oleh Transaction.php & Library.php)
CREATE OR REPLACE PROCEDURE public.sp_settle_transaction_and_grant(
    IN p_invoice_number VARCHAR,
    IN p_status VARCHAR DEFAULT 'settlement',
    IN p_payment_type VARCHAR DEFAULT 'qris',
    IN p_midtrans_tx_id VARCHAR DEFAULT NULL
)
LANGUAGE plpgsql
AS $$
DECLARE
    v_tx_id BIGINT;
    v_buyer_id BIGINT;
    v_norm_status VARCHAR := LOWER(TRIM(p_status));
BEGIN
    UPDATE public.transactions
    SET status                  = v_norm_status,
        payment_type            = COALESCE(NULLIF(TRIM(p_payment_type), ''), payment_type),
        midtrans_transaction_id = COALESCE(NULLIF(TRIM(p_midtrans_tx_id), ''), midtrans_transaction_id),
        paid_at                 = COALESCE(paid_at, NOW()),
        updated_at              = NOW()
    WHERE invoice_number = p_invoice_number
    RETURNING id, buyer_id INTO v_tx_id, v_buyer_id;

    IF v_tx_id IS NOT NULL AND v_norm_status IN ('settlement', 'capture') THEN
        INSERT INTO public.entitlements (
            public_id, user_id, asset_id, transaction_id, source, granted_at, created_at, updated_at
        )
        SELECT
            gen_random_uuid(), v_buyer_id, td.asset_id, v_tx_id, 'purchase', NOW(), NOW(), NOW()
        FROM public.transaction_details td
        WHERE td.transaction_id = v_tx_id
        ON CONFLICT (user_id, asset_id) DO NOTHING;
    END IF;
END;
$$;

-- C. Stored Procedure Kelola Item Keranjang (Dipakai oleh Cart.php)
CREATE OR REPLACE PROCEDURE public.sp_toggle_cart_item(
    IN p_user_id BIGINT,
    IN p_asset_id BIGINT,
    IN p_action VARCHAR
)
LANGUAGE plpgsql
AS $$
BEGIN
    IF LOWER(TRIM(p_action)) = 'remove' THEN
        DELETE FROM public.cart_items
        WHERE user_id = p_user_id AND asset_id = p_asset_id;
    ELSIF LOWER(TRIM(p_action)) = 'add' THEN
        IF EXISTS (
            SELECT 1 FROM public.v_catalog_assets
            WHERE id = p_asset_id AND price > 0
        ) AND NOT EXISTS (
            SELECT 1 FROM public.entitlements
            WHERE user_id = p_user_id AND asset_id = p_asset_id
        ) THEN
            INSERT INTO public.cart_items (user_id, asset_id, added_at)
            VALUES (p_user_id, p_asset_id, NOW())
            ON CONFLICT (user_id, asset_id) DO NOTHING;
        END IF;
    END IF;
END;
$$;

-- D. Stored Procedure Persetujuan Pengajuan Penjual (Dipakai oleh Admin.php)
CREATE OR REPLACE PROCEDURE public.sp_approve_seller_request(
    IN p_user_id BIGINT,
    IN p_admin_id BIGINT
)
LANGUAGE plpgsql
AS $$
BEGIN
    UPDATE public.seller_profiles
    SET status = 'approved',
        reject_reason = NULL,
        reviewed_by = p_admin_id,
        reviewed_at = NOW(),
        updated_at = NOW()
    WHERE user_id = p_user_id;

    IF FOUND THEN
        UPDATE public.users
        SET role = 'seller'::user_role,
            is_active = TRUE,
            updated_at = NOW()
        WHERE id = p_user_id
          AND LOWER(role::text) <> 'admin';
    END IF;
END;
$$;

-- E. Stored Procedure Pembaruan Komisi Platform + Audit Log (Dipakai oleh Admin.php)
CREATE OR REPLACE PROCEDURE public.sp_update_platform_commission(
    IN p_commission_percent NUMERIC,
    IN p_note TEXT,
    IN p_admin_id BIGINT
)
LANGUAGE plpgsql
AS $$
BEGIN
    INSERT INTO public.platform_settings (setting_key, setting_value, updated_by, updated_at)
    VALUES ('commission_percent', p_commission_percent::text, p_admin_id, NOW())
    ON CONFLICT (setting_key)
    DO UPDATE SET setting_value = EXCLUDED.setting_value,
                  updated_by    = EXCLUDED.updated_by,
                  updated_at    = NOW();

    INSERT INTO public.platform_fee_logs (commission_percent, note, changed_by, created_at)
    VALUES (p_commission_percent, p_note, p_admin_id, NOW());
END;
$$;