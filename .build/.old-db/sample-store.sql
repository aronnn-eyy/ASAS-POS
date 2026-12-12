-- Sets the sample store on an EXISTING install (the schema only applies to fresh installs).
-- Run in phpMyAdmin > asas_pos > SQL tab. Or just edit it in the POS under Settings > Store.
INSERT INTO settings (k,v) VALUES ('store_name','ASAS Coffee Shop'),('address','Quezon City, Philippines')
ON DUPLICATE KEY UPDATE v=VALUES(v);
