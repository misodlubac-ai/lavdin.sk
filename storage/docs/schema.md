# Database Schema

To generate the full schema from the live database, run:
```bash
php test_db.php
```

If PDO MySQL is not available in your CLI environment, you can export the schema manually using:
```bash
mysqldump -d -u root -p lavdin_db > schema.sql
```

The `schema.sql` file in the root directory contains the structure of the database at the time of the latest export. Please keep it updated.
