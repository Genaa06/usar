<?php
// $pageTitle يمكن تحديده قبل تضمين هذا الملف
if (!isset($pageTitle)) { $pageTitle = 'منصة الأسر المنتجة'; }
// $basePath: يحدد المسار النسبي لملفات assets حسب عمق الصفحة (مثلاً '../' داخل admin/seller/customer)
if (!isset($basePath)) { $basePath = ''; }
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo clean($pageTitle); ?> | منصة الأسر المنتجة</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
<link href="<?php echo $basePath; ?>assets/css/style.css" rel="stylesheet">
</head>
<body>
