-- Koreksi status APPROVED ganda yang membuat tombol Approve reviewer lain hilang.
-- Hanya target dengan reviewer lama yang diketahui dan reviewer satunya belum tercatat.
DROP TEMPORARY TABLE IF EXISTS tmp_legacy_mirrored_approval_targets;
CREATE TEMPORARY TABLE tmp_legacy_mirrored_approval_targets AS
SELECT ss.id AS section_id, reviewer.level AS reviewer_role
FROM submission_sections ss
JOIN submissions s ON s.id = ss.submission_id
JOIN tbl_user reviewer ON reviewer.id_user = COALESCE(s.reviewed_by, s.dosen_reviewed_by, s.preceptor_reviewed_by)
WHERE ss.status = 'approved'
  AND ss.dosen_review_status = 'approved'
  AND ss.preceptor_review_status = 'approved'
  AND (
    (reviewer.level = 'Dosen' AND s.preceptor_reviewed_by IS NULL)
    OR (reviewer.level = 'Preceptor' AND s.dosen_reviewed_by IS NULL)
  );

SELECT COUNT(*) AS sections_to_fix FROM tmp_legacy_mirrored_approval_targets;

START TRANSACTION;
UPDATE submission_sections ss
JOIN tmp_legacy_mirrored_approval_targets target ON target.section_id = ss.id
SET
  ss.dosen_review_status = IF(target.reviewer_role = 'Preceptor', 'submitted', 'approved'),
  ss.preceptor_review_status = IF(target.reviewer_role = 'Preceptor', 'approved', 'submitted'),
  ss.updated_at = NOW();

-- Satu reviewer approved berarti section menunggu reviewer lainnya.
UPDATE submission_sections ss
JOIN tmp_legacy_mirrored_approval_targets target ON target.section_id = ss.id
SET ss.status = 'submitted', ss.updated_at = NOW();
COMMIT;

DROP TEMPORARY TABLE tmp_legacy_mirrored_approval_targets;
