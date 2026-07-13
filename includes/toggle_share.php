<?php
// Deprecated location — kept only because this environment could not delete
// the file. The live endpoint is /toggle_share.php (root), which is what
// assets/js/upload.js calls. This file is unreachable anyway: includes/
// is blocked entirely by includes/.htaccess (Require all denied).
http_response_code(404);
exit;
