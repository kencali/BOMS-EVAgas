<?php
// The website root is intentionally a minimal entry point.  The application
// itself remains under /public so its existing relative URL structure is kept.
header('Location: /public/index.html', true, 302);
exit;
