<?php
header('Content-Type: application/json');

// Database configuration
$host = 'localhost';
$dbname = 'medium_crawler';
$username = 'root';
$password = '';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

class MediumCrawler {
    private $pdo;
    
    public function __construct($host, $dbname, $username, $password) {
        try {
            $this->pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $e) {
            throw new Exception('Database connection failed: ' . $e->getMessage());
        }
    }
    
    public function crawl($crawlType, $url = '', $publication = '') {
        $this->logAction('crawl_started', "Type: $crawlType, URL: $url, Publication: $publication");
        
        switch ($crawlType) {
            case 'single':
                return $this->crawlSingleArticle($url);
            case 'publication':
                return $this->crawlPublication($publication);
            case 'author':
                return $this->crawlAuthor($url);
            default:
                throw new Exception('Invalid crawl type');
        }
    }
    
    private function crawlSingleArticle($url) {
        if (empty($url)) {
            throw new Exception('URL is required for single article crawl');
        }
        
        // Check if article already exists
        $existing = $this->getArticleByUrl($url);
        if ($existing) {
            return [
                'success' => true,
                'message' => 'Article already exists in database',
                'articles' => [$existing],
                'stats' => $this->getStats()
            ];
        }
        
        $article = $this->extractArticleData($url);
        $saved = $this->saveArticle($article);
        
        if ($saved) {
            return [
                'success' => true,
                'message' => 'Article extracted and saved successfully',
                'articles' => [$article],
                'stats' => $this->getStats()
            ];
        } else {
            throw new Exception('Failed to save article to database');
        }
    }
    
    private function crawlPublication($publication) {
        $publicationUrls = [
            'freecodecamp' => 'https://medium.com/freecodecamp',
            'the-startup' => 'https://medium.com/swlh',
            'towards-data-science' => 'https://towardsdatascience.com'
        ];
        
        if (!isset($publicationUrls[$publication])) {
            throw new Exception('Invalid publication selected');
        }
        
        $baseUrl = $publicationUrls[$publication];
        $articles = $this->extractPublicationArticles($baseUrl);
        $newArticles = [];
        
        foreach ($articles as $article) {
            if (!$this->getArticleByUrl($article['url'])) {
                if ($this->saveArticle($article)) {
                    $newArticles[] = $article;
                }
            }
        }
        
        return [
            'success' => true,
            'message' => count($newArticles) . ' new articles found and saved',
            'articles' => $newArticles,
            'stats' => $this->getStats()
        ];
    }
    
    private function crawlAuthor($url) {
        // Implementation for author profile crawling
        // This would extract all articles from an author's profile page
        throw new Exception('Author crawling not implemented in this demo');
    }
    
    private function extractArticleData($url) {
        $html = $this->fetchUrl($url);
        
        // For demo purposes, we'll create mock data since actual Medium scraping requires handling JavaScript
        // In a real implementation, you would use proper HTML parsing
        return $this->parseMediumArticle($html, $url);
    }
    
    private function extractPublicationArticles($baseUrl) {
        // Mock implementation - in real scenario, you would parse the publication page
        $mockArticles = [];
        
        switch ($baseUrl) {
            case 'https://medium.com/freecodecamp':
                $mockArticles = [
                    [
                        'title' => 'How to Learn Programming - A Comprehensive Guide',
                        'content' => 'Learning to program can be challenging, but with the right approach...',
                        'excerpt' => 'A complete guide for beginners starting their programming journey...',
                        'author' => 'freeCodeCamp Team',
                        'publication_date' => date('Y-m-d', strtotime('-5 days')),
                        'read_time' => '8 min read',
                        'claps' => 2500,
                        'tags' => 'programming, learning, beginners, coding',
                        'url' => 'https://medium.com/freecodecamp/how-to-learn-programming-complete-guide'
                    ],
                    [
                        'title' => 'JavaScript ES6 Features You Need to Know',
                        'content' => 'ES6 brought significant improvements to JavaScript...',
                        'excerpt' => 'Explore the most important ES6 features that every developer should know...',
                        'author' => 'Sarah Johnson',
                        'publication_date' => date('Y-m-d', strtotime('-3 days')),
                        'read_time' => '6 min read',
                        'claps' => 1800,
                        'tags' => 'javascript, es6, web development',
                        'url' => 'https://medium.com/freecodecamp/javascript-es6-features-guide'
                    ]
                ];
                break;
                
            case 'https://medium.com/swlh':
                $mockArticles = [
                    [
                        'title' => '10 Startup Lessons From Building My First SaaS',
                        'content' => 'Building a SaaS product taught me valuable lessons about business...',
                        'excerpt' => 'Real-world insights from launching a successful software service...',
                        'author' => 'Mike Chen',
                        'publication_date' => date('Y-m-d', strtotime('-2 days')),
                        'read_time' => '5 min read',
                        'claps' => 1200,
                        'tags' => 'startup, saas, entrepreneurship, business',
                        'url' => 'https://medium.com/swlh/startup-lessons-saas-building'
                    ]
                ];
                break;
        }
        
        return $mockArticles;
    }
    
    private function parseMediumArticle($html, $url) {
        // Mock parsing - in real implementation, use DOMDocument or SimpleHTMLDom
        // This is a simplified version for demonstration
        
        $article = [
            'title' => 'Sample Medium Article Title',
            'content' => 'This is the full content of the Medium article...',
            'excerpt' => 'This is a brief excerpt from the article...',
            'author' => 'Sample Author',
            'publication_date' => date('Y-m-d'),
            'read_time' => '5 min read',
            'claps' => rand(100, 5000),
            'tags' => 'technology, programming, web development',
            'url' => $url
        ];
        
        // Extract actual data from HTML if available
        if (preg_match('/<title[^>]*>(.*?)<\/title>/', $html, $matches)) {
            $article['title'] = strip_tags($matches[1]);
        }
        
        return $article;
    }
    
    private function fetchUrl($url) {
        $ch = curl_init();
        
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36',
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => false
        ]);
        
        $html = curl_exec($ch);
        
        if (curl_error($ch)) {
            throw new Exception('Failed to fetch URL: ' . curl_error($ch));
        }
        
        curl_close($ch);
        return $html;
    }
    
    private function getArticleByUrl($url) {
        $stmt = $this->pdo->prepare("SELECT * FROM articles WHERE url = ?");
        $stmt->execute([$url]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    private function saveArticle($article) {
        $sql = "INSERT INTO articles (title, content, author, publication_date, url, excerpt, read_time, claps, tags) 
                VALUES (:title, :content, :author, :publication_date, :url, :excerpt, :read_time, :claps, :tags)";
        
        $stmt = $this->pdo->prepare($sql);
        
        return $stmt->execute([
            ':title' => $article['title'],
            ':content' => $article['content'],
            ':author' => $article['author'],
            ':publication_date' => $article['publication_date'],
            ':url' => $article['url'],
            ':excerpt' => $article['excerpt'] ?? '',
            ':read_time' => $article['read_time'] ?? '',
            ':claps' => $article['claps'] ?? 0,
            ':tags' => $article['tags'] ?? ''
        ]);
    }
    
    private function getStats() {
        $total = $this->pdo->query("SELECT COUNT(*) as count FROM articles")->fetch()['count'];
        $new = $this->pdo->query("SELECT COUNT(*) as count FROM articles WHERE created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)")->fetch()['count'];
        
        return [
            'total_articles' => $total,
            'new_articles' => $new,
            'avg_read_time' => '5 min'
        ];
    }
    
    private function logAction($action, $details) {
        $stmt = $this->pdo->prepare("INSERT INTO crawler_logs (action, details) VALUES (?, ?)");
        $stmt->execute([$action, $details]);
    }
}

try {
    $crawler = new MediumCrawler($host, $dbname, $username, $password);
    
    $crawlType = $_POST['crawlType'] ?? 'single';
    $url = $_POST['url'] ?? '';
    $publication = $_POST['publication'] ?? '';
    
    $result = $crawler->crawl($crawlType, $url, $publication);
    echo json_encode($result);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>