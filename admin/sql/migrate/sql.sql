-- fix. Comment inherits root_tale_id.is_for_registered
-- Comments (descendants) always follow the visibility of their root tale.
UPDATE tale AS child
INNER JOIN tale AS root ON root.id = child.root_tale_id
SET child.is_for_registered = root.is_for_registered
WHERE child.root_tale_id IS NOT NULL
  AND child.root_tale_id <> 0;
