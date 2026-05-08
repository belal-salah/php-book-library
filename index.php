// بلال اسامة صلاح - 120220861

<?php
// مشروع ويب 2 - مكتبة الكتب
// تشغيل الجلسة أول شي عشان نتجنب خطأ الـ headers
session_start();

// التصنيفات المطلوبة بالسؤال (خليتها إنجليزي عشان الشرط)
$genres = ["Fiction", "Non-Fiction", "Science", "History", "Biography", "Technology"];

// تجهيز مصفوفة الكتب المبدئية لو الجلسة لسا فاضية
if (!isset($_SESSION['books'])) {
    $_SESSION['books'] = [
        [
            'id' => 1,
            'title' => 'The Pragmatic Programmer',
            'author' => 'Andy Hunt',
            'genre' => 'Technology',
            'year' => 1999,
            'pages' => 352,
            'image_url' => 'https://sl.bing.net/hypcZkJt0mW'
        ],
        [
            'id' => 2,
            'title' => 'Clean Code',
            'author' => 'Robert C. Martin',
            'genre' => 'Technology',
            'year' => 2008,
            'pages' => 464,
            'image_url' => 'https://sl.bing.net/ks3JRLZIfe0'
        ],
        [
            'id' => 3,
            'title' => 'Dune',
            'author' => 'Frank Herbert',
            'genre' => 'Science',
            'year' => 1965,
            'pages' => 412,
            'image_url' => 'https://sl.bing.net/cpMUxtiwz7I'
        ]
    ];
}
$books = $_SESSION['books'];

// مصفوفة الأخطاء والداتا اللي راجعة من الفورم
$errors = [];
$submittedData = [
    'title' => '', 'author' => '', 'genre' => '', 
    'year' => '', 'pages' => '', 'image_url' => '', 'edit_id' => ''
];

// التأكد إذا في داتا انبعتت
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // كود الحذف
    if (isset($_POST['action']) && $_POST['action'] === 'delete') {
        $delete_id = (int)$_POST['delete_id'];
        
        // نشيل الكتاب من المصفوفة
        $books = array_filter($books, function($book) use ($delete_id) {
            return $book['id'] !== $delete_id;
        });
        
        // إعادة ترتيب الاندكس
        $books = array_values($books);
        $_SESSION['books'] = $books;
        $_SESSION['success'] = "تم حذف الكتاب بنجاح.";
        
        header("Location: index.php");
        exit;
    }

    // تنظيف المدخلات (مهم عشان الحماية)
    $title = htmlspecialchars(trim($_POST['title'] ?? ''));
    $author = htmlspecialchars(trim($_POST['author'] ?? ''));
    $genre = htmlspecialchars(trim($_POST['genre'] ?? ''));
    $year = htmlspecialchars(trim($_POST['year'] ?? ''));
    $pages = htmlspecialchars(trim($_POST['pages'] ?? ''));
    $image_url = htmlspecialchars(trim($_POST['image_url'] ?? ''));
    $edit_id = htmlspecialchars(trim($_POST['edit_id'] ?? ''));

    // حفظ الداتا عشان نرجعها لو في خطأ
    $submittedData = compact('title', 'author', 'genre', 'year', 'pages', 'image_url', 'edit_id');

    // شروط الـ Validation
    if (empty($title) || strlen($title) < 3 || strlen($title) > 120) {
        $errors['title'] = "عنوان الكتاب مطلوب (بين 3 و 120 حرف).";
    }

    if (empty($author) || count(explode(' ', trim($author))) < 2) {
        $errors['author'] = "اسم المؤلف مطلوب (لازم يكون مقطعين على الأقل).";
    }

    if (empty($genre) || !in_array($genre, $genres)) {
        $errors['genre'] = "الرجاء اختيار تصنيف صحيح من القائمة.";
    }

    $currentYear = (int)date("Y");
    if (empty($year) || !preg_match('/^\d{4}$/', $year) || (int)$year < 1000 || (int)$year > $currentYear) {
        $errors['year'] = "سنة النشر مطلوبة (أرقام فقط وتكون منطقية).";
    }

    if (empty($pages) || !filter_var($pages, FILTER_VALIDATE_INT) || (int)$pages <= 0) {
        $errors['pages'] = "عدد الصفحات مطلوب ولازم يكون أكبر من صفر.";
    }

    // التشييك على امتداد الصورة لو تم إدخالها
    if (!empty($image_url)) {
        $ext = strtolower(pathinfo(parse_url($image_url, PHP_URL_PATH), PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
            $errors['image_url'] = "رابط الصورة لازم ينتهي بـ jpg, jpeg, png, أو gif.";
        }
    }

    // في حال ما كان في أي أخطاء
    if (empty($errors)) {
        if (!empty($edit_id)) {
            // تحديث كتاب موجود
            foreach ($books as &$book) {
                if ($book['id'] == $edit_id) {
                    $book['title'] = $title;
                    $book['author'] = $author;
                    $book['genre'] = $genre;
                    $book['year'] = (int)$year;
                    $book['pages'] = (int)$pages;
                    $book['image_url'] = $image_url;
                    break;
                }
            }
            $_SESSION['success'] = "تم تحديث بيانات الكتاب.";
        } else {
            // توليد آي دي جديد بدون دالة count
            $max_id = 0;
            foreach ($books as $book) {
                if ($book['id'] > $max_id) {
                    $max_id = $book['id'];
                }
            }
            $new_id = $max_id + 1;

            // إضافة الكتاب للمصفوفة
            $books[] = [
                'id' => $new_id,
                'title' => $title,
                'author' => $author,
                'genre' => $genre,
                'year' => (int)$year,
                'pages' => (int)$pages,
                'image_url' => $image_url
            ];
            $_SESSION['success'] = "تم إضافة الكتاب للمكتبة بنجاح.";
        }

        // حفظ الشغل في الجلسة وعمل ريفرش
        $_SESSION['books'] = $books;
        $submittedData = []; 
        header("Location: index.php");
        exit;
    }
}

// المتغيرات الخاصة بالبحث والترتيب وتحديد وضع التعديل
$searchQuery = htmlspecialchars(trim($_GET['search'] ?? ''));
$sortQuery = htmlspecialchars(trim($_GET['sort'] ?? ''));
$isEditMode = false;

// تعبئة الفورم لو كنا في وضع التعديل (Edit Mode)
if (isset($_GET['edit_id']) && empty($errors) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $edit_id = (int)$_GET['edit_id'];
    foreach ($books as $book) {
        if ($book['id'] === $edit_id) {
            $submittedData = $book;
            $submittedData['edit_id'] = $book['id'];
            $isEditMode = true;
            break;
        }
    }
} elseif (!empty($submittedData['edit_id'])) {
    $isEditMode = true;
}

// كود الفلترة والبحث
$displayBooks = $books;
if (!empty($searchQuery)) {
    $displayBooks = array_filter($displayBooks, function($book) use ($searchQuery) {
        return stripos($book['title'], $searchQuery) !== false || 
               stripos($book['author'], $searchQuery) !== false;
    });
}

// كود الترتيب (Sorting)
if (!empty($sortQuery) && in_array($sortQuery, ['id', 'title', 'author', 'genre', 'year', 'pages'])) {
    usort($displayBooks, function($a, $b) use ($sortQuery) {
        return $a[$sortQuery] <=> $b[$sortQuery];
    });
}

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مكتبة الكتب | مشروع ويب 2</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
    </style>
</head>
<body class="bg-light">

<div class="container mt-5 mb-5">
    <h2 class="text-center mb-4">نظام إدارة مكتبة الكتب</h2>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($_SESSION['success']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="إغلاق"></button>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger" role="alert">
            يوجد بعض الأخطاء في البيانات المدخلة، يرجى مراجعة الفورم.
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-lg-4 mb-4">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0"><?= $isEditMode ? 'تحديث بيانات الكتاب' : 'إضافة كتاب جديد' ?></h5>
                </div>
                <div class="card-body">
                    <form action="index.php" method="POST" novalidate>
                        <input type="hidden" name="edit_id" value="<?= htmlspecialchars($submittedData['edit_id'] ?? '') ?>">

                        <div class="mb-3">
                            <label for="title" class="form-label">عنوان الكتاب</label>
                            <input type="text" class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>" 
                                   id="title" name="title" value="<?= htmlspecialchars($submittedData['title'] ?? '') ?>">
                            <?php if (isset($errors['title'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['title']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="author" class="form-label">اسم المؤلف</label>
                            <input type="text" class="form-control <?= isset($errors['author']) ? 'is-invalid' : '' ?>" 
                                   id="author" name="author" value="<?= htmlspecialchars($submittedData['author'] ?? '') ?>">
                            <?php if (isset($errors['author'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['author']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="genre" class="form-label">التصنيف</label>
                            <select class="form-select <?= isset($errors['genre']) ? 'is-invalid' : '' ?>" id="genre" name="genre">
                                <option value="">اختر التصنيف</option>
                                <?php foreach ($genres as $g): ?>
                                    <option value="<?= htmlspecialchars($g) ?>" <?= ($submittedData['genre'] ?? '') === $g ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($g) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['genre'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['genre']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="year" class="form-label">سنة النشر</label>
                            <input type="number" class="form-control <?= isset($errors['year']) ? 'is-invalid' : '' ?>" 
                                   id="year" name="year" value="<?= htmlspecialchars($submittedData['year'] ?? '') ?>">
                            <?php if (isset($errors['year'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['year']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="pages" class="form-label">عدد الصفحات</label>
                            <input type="number" class="form-control <?= isset($errors['pages']) ? 'is-invalid' : '' ?>" 
                                   id="pages" name="pages" value="<?= htmlspecialchars($submittedData['pages'] ?? '') ?>">
                            <?php if (isset($errors['pages'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['pages']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="image_url" class="form-label">رابط الغلاف (اختياري)</label>
                            <input type="text" class="form-control <?= isset($errors['image_url']) ? 'is-invalid' : '' ?>" 
                                   id="image_url" name="image_url" value="<?= htmlspecialchars($submittedData['image_url'] ?? '') ?>" placeholder="http://...">
                            <?php if (isset($errors['image_url'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['image_url']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">
                                <?= $isEditMode ? 'حفظ التعديلات' : 'إضافة للمكتبة' ?>
                            </button>
                            <?php if ($isEditMode): ?>
                                <a href="index.php" class="btn btn-secondary">إلغاء التعديل</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-body">
                    <form action="index.php" method="GET" class="mb-3">
                        <div class="input-group">
                            <input type="text" class="form-control" name="search" placeholder="ابحث باسم الكتاب أو المؤلف..." 
                                   value="<?= htmlspecialchars($searchQuery) ?>">
                            <button class="btn btn-outline-secondary" type="submit">بحث</button>
                            <a href="index.php" class="btn btn-outline-danger">مسح الفلتر</a>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-striped table-hover table-bordered align-middle text-center">
                            <thead class="table-dark">
                                <tr>
                                    <th><a href="?sort=id&search=<?= urlencode($searchQuery) ?>" class="text-white text-decoration-none">#</a></th>
                                    <th>الغلاف</th>
                                    <th><a href="?sort=title&search=<?= urlencode($searchQuery) ?>" class="text-white text-decoration-none">العنوان</a></th>
                                    <th><a href="?sort=author&search=<?= urlencode($searchQuery) ?>" class="text-white text-decoration-none">المؤلف</a></th>
                                    <th><a href="?sort=genre&search=<?= urlencode($searchQuery) ?>" class="text-white text-decoration-none">التصنيف</a></th>
                                    <th><a href="?sort=year&search=<?= urlencode($searchQuery) ?>" class="text-white text-decoration-none">السنة</a></th>
                                    <th><a href="?sort=pages&search=<?= urlencode($searchQuery) ?>" class="text-white text-decoration-none">الصفحات</a></th>
                                    <th>إجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($displayBooks)): ?>
                                    <tr><td colspan="8">لا يوجد كتب لعرضها.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($displayBooks as $book): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($book['id']) ?></td>
                                            <td>
                                                <?php if (!empty($book['image_url'])): ?>
                                                    <img src="<?= htmlspecialchars($book['image_url']) ?>" alt="غلاف" style="width: 40px; height: 50px; object-fit: cover; border-radius: 4px;">
                                                <?php else: ?>
                                                    <span class="text-muted small">بدون غلاف</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= htmlspecialchars($book['title']) ?></td>
                                            <td><?= htmlspecialchars($book['author']) ?></td>
                                            <td><span class="badge bg-secondary"><?= htmlspecialchars($book['genre']) ?></span></td>
                                            <td><?= htmlspecialchars($book['year']) ?></td>
                                            <td><?= htmlspecialchars($book['pages']) ?></td>
                                            <td>
                                                <div class="btn-group btn-group-sm" role="group">
                                                    <a href="?edit_id=<?= $book['id'] ?>" class="btn btn-warning">تعديل</a>
                                                    <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?= $book['id'] ?>">
                                                        حذف
                                                    </button>
                                                </div>

                                                <div class="modal fade" id="deleteModal<?= $book['id'] ?>" tabindex="-1" aria-labelledby="deleteModalLabel<?= $book['id'] ?>" aria-hidden="true">
                                                    <div class="modal-dialog">
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title" id="deleteModalLabel<?= $book['id'] ?>">تأكيد الحذف</h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                                                            </div>
                                                            <div class="modal-body text-start">
                                                                هل أنت متأكد أنك تريد حذف كتاب "<strong><?= htmlspecialchars($book['title']) ?></strong>"؟
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">تراجع</button>
                                                                <form action="index.php" method="POST" class="d-inline">
                                                                    <input type="hidden" name="action" value="delete">
                                                                    <input type="hidden" name="delete_id" value="<?= $book['id'] ?>">
                                                                    <button type="submit" class="btn btn-danger">نعم، احذف الكتاب</button>
                                                                </form>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>