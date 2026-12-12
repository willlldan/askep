-- Backfill status reviewer per section untuk production.
-- Jalankan setelah `add_section_review_fields.sql`.

UPDATE submission_sections ss
LEFT JOIN submissions s ON s.id = ss.submission_id
LEFT JOIN tbl_user reviewer ON reviewer.id_user = s.reviewed_by
SET
  ss.dosen_review_status = CASE
    WHEN reviewer.level = 'Preceptor' THEN IF(ss.status = 'draft', 'draft', 'submitted')
    ELSE ss.status
  END,
  ss.preceptor_review_status = CASE
    WHEN reviewer.level = 'Preceptor' THEN ss.status
    ELSE IF(ss.status = 'draft', 'draft', 'submitted')
  END
WHERE ss.dosen_review_status = 'draft' AND ss.preceptor_review_status = 'draft';

UPDATE submission_sections
SET status = CASE
  WHEN dosen_review_status = 'revision' OR preceptor_review_status = 'revision' THEN 'revision'
  WHEN dosen_review_status = 'approved' AND preceptor_review_status = 'approved' THEN 'approved'
  WHEN dosen_review_status IN ('submitted', 'approved') OR preceptor_review_status IN ('submitted', 'approved') THEN 'submitted'
  ELSE 'draft'
END;
