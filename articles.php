<?php
// Database configuration
$host = 'localhost';
$dbname = 'medium_crawler';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Get articles with pagination
    $page = $_GET['page'] ?? 1;
    $limit = 10;
    $offset = ($page - 1) * $limit;
    
    $stmt = $pdo->prepare("SELECT SQL_CALC_FOUND_ROWS * FROM articles ORDER BY created_at DESC LIMIT :limit OFFSET :offset");
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $totalStmt = $pdo->query("SELECT FOUND_ROWS() as total");
    $totalArticles = $totalStmt->fetch()['total'];
    $totalPages = ceil($totalArticles / $limit);
    
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stored Medium Articles</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📚 Stored Medium Articles</h1>
            <p>All articles extracted and stored in the database</p>
            <div class="stats">
                <div class="stat-card">
                    <span class="stat-number"><?php echo $totalArticles; ?></span>
                    <span class="stat-label">Total Articles</span>
                </div>
                <div class="stat-card">
                    <span class="stat-number"><?php echo $page; ?> / <?php echo $totalPages; ?></span>
                    <span class="stat-label">Current Page</span>
                </div>
            </div>
        </div>
        
        <?php if (empty($articles)): ?>
            <div class="alert alert-warning text-center">
                <p>No articles found in the database. Start by crawling some Medium articles!</p>
                <a href="index.html" class="btn mt-20">Start Crawling</a>
            </div>
        <?php else: ?>
            <div class="article-grid">
                <?php foreach ($articles as $article): ?>
                    <div class="article-card">
                        <h2 class="article-title"><?php echo htmlspecialchars($article['title']); ?></h2>
                        <div class="article-meta">
                            <span class="meta-item">✍️ <?php echo htmlspecialchars($article['author']); ?></span>
                            <span class="meta-item">📅 <?php echo $article['publication_date']; ?></span>
                            <span class="meta-item">⏱️ <?php echo $article['read_time']; ?></span>
                            <span class="meta-item">👏 <?php echo $article['claps']; ?> claps</span>
                        </div>
                        <div class="article-content">
                            <p><strong>Excerpt:</strong> <?php echo htmlspecialchars(substr($article['excerpt'] ?: $article['content'], 0, 200)); ?>...</p>
                        </div>
                        <?php if (!empty($article['tags'])): ?>
                            <div class="article-tags">
                                <?php 
                                $tags = explode(',', $article['tags']);
                                foreach ($tags as $tag): 
                                ?>
                                    <span class="tag"><?php echo htmlspecialchars(trim($tag)); ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <div class="article-meta">
                            <span class="meta-item">💾 Stored: <?php echo $article['created_at']; ?></span>
                        </div>
                        <div class="actions">
                            <a href="<?php echo htmlspecialchars($article['url']); ?>" target="_blank" class="btn btn-secondary">
                                Read Original Article
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>">Previous</a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="current"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?php echo $page + 1; ?>">Next</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
        
        <div class="text-center mt-20">
            <a href="index.html" class="btn">← Back to Crawler</a>
        </div>
    </div>
</body>
</html>