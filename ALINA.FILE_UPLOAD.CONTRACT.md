# ALINA. File upload and storage con

## Initial idea.

Depending on a role users may have permission to upload files.

All users' files are stored in:

ALINA_WEB_PATH/uploads/<user_id>/<file_hash>.extension.

On upload each file is renamed to it's hash value to exclude duplications in storing the same copies of a file.

At the same momnet DB.file table stores newly uploaded file information.

DB.file.name_human has initial file name.

DB.file.entity_table
DB.file.entity_id
- are columns that store an Application Entity (tale, profile, anything else) the file is related (attached) to,

DB.file.owner_id - the user.id who has initially uploaded the file.

## Delete.

Physically File may be deleted by roles:
- admin
- moderator
- owner of file

In an Entity where File is attached to the file may be removed by:
- admin
- moderator
- owner of entity

On deletion of a file the Backend:
- checks ownership level of Current User.
- [VIRTUAL DELETION] For Owner of Entity (or higher roles) only DB.file row is removed for appropriate file.id.
- [PHYSICAL DELETION] For owner of File (or higher role) Backend checks if file with same name_fs and owner_id is mentioned in DB.file. If DB.file.name_fs exists anywhere else, then file is not deleted physically and process of deletion finishes. If this is the only file - then it is deleted physically.

## Upload

When file is uploaded as attachment to an Entity (tale, profile, else...) then Backend checks:
- if the file with DB.file.name_fs, owner_id, entity_table, entity_id already exists. If true: physically new file is not created. Previously existing DB.file row is not changed except name_human. New DB.file row is not created; DB.file.name_human is changed to newly uploaded file name when possible. If not possible - old file name_human remains.
- If only DB.file.name_fs AND DB.file.owner_id already exists - new DB.file row is created.
- If nothing of above: normal upload process with physical file creation and DB row.

## Upload Images.

Since images are compressed during upload processing their DB.file.name_fs are in accordance with initial file hash which they have had before compression.

## Upload Videos.

Since videos are converted during upload processing their DB.file.name_fs are in accordance with initial file hash which they have had before conversion.

## Upload. Case different users upload to the same Entity.

Consider TaleZ. Already: UserA has attached fileN (DB.file.name_human = AAA).
Now UserB uploads the same fileN (same content, same name_fs) with DB.file.name_human = BBB to TaleZ.

Backend result:

- No new DB.file row is created. TaleZ keeps the single attachment: the row of UserA (file.id, entity, owner_id of UserA stay unchanged).
- DB.file.name_human is changed AAA -> BBB. Newest upload wins. If BBB is not safe as a raw file system name - AAA remains.
- The response returns the existing row of UserA, so UserB sees fileN attached to TaleZ. No messages or warnings.
- Physically: the stored copy of UserA (uploads/<A>/hash.ext) stays the referenced file. The redundant copy of UserB (uploads/<B>/hash.ext) is removed from disk - unless UserB's own copy is still referenced by other attachments of UserB (then it is kept).

## Upload. Case file uploads without Entity relation.

When upload comes without entity_table and entity_id (editor inserts, "just a file" uploads):

- Backend stores the file as usual: physical copy in uploads/<user_id>/hash.ext. If the same user already has this content, the existing physical copy is linked and no second copy is stored.
- DB.file row is created with entity_table = NULL and entity_id = NULL. owner_id, name_human, name_fs, url_path, size are stored as usual.
- Such rows never appear in Entity attachment listings (getFiles/<entity>/<id>). They appear only in the by-owner listing (getFilesByOwner).
- Repeated uploads of the same content without Entity create a new DB.file row each time. All such rows share the same physical copy.
- Deletion works by the same rules: owner of file / admin / moderator. The physical file is removed when its last link is deleted.
- There is no mechanism to attach such a row to an Entity later.
