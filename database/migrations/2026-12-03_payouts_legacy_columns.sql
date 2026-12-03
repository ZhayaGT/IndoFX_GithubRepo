BEGIN;

SET LOCAL lock_timeout = '5s';
SET LOCAL statement_timeout = '30s';

ALTER TABLE public.payout_requests
    ADD COLUMN IF NOT EXISTS ref_number text,
    ADD COLUMN IF NOT EXISTS proof_file_path text,
    ADD COLUMN IF NOT EXISTS proof_file_name text,
    ADD COLUMN IF NOT EXISTS reviewed_by bigint REFERENCES public.users(id),
    ADD COLUMN IF NOT EXISTS reviewed_at timestamptz;

DO $$
BEGIN
    IF EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = 'public' AND table_name = 'payout_requests'
          AND column_name = 'reference_number'
    ) THEN
        UPDATE public.payout_requests
        SET ref_number = reference_number
        WHERE ref_number IS NULL AND reference_number IS NOT NULL;
    END IF;
    IF EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = 'public' AND table_name = 'payout_requests'
          AND column_name = 'processed_at'
    ) THEN
        UPDATE public.payout_requests
        SET reviewed_at = processed_at
        WHERE reviewed_at IS NULL AND processed_at IS NOT NULL;
    END IF;
END
$$;

COMMIT;
