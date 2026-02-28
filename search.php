<?php
// Database configuration
$host = 'localhost';
$dbname = 'pi_db';
$username = 'root';
$password = '';

// Connect to database
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Get search parameters
$search_type = $_GET['search_type'] ?? 'pdb_id';
$search_term = $_GET['search_term'] ?? '';

// Build search query
$sql = "SELECT * FROM final WHERE 1=1";
$params = [];

if (!empty($search_term)) {
    switch($search_type) {
        case 'pdb_id':
            $sql .= " AND PDB_ID LIKE ?";
            $params[] = "%$search_term%";
            break;
        case 'uniprot_id':
            $sql .= " AND UniProt_ID LIKE ?";
            $params[] = "%$search_term%";
            break;
        case 'ec_number':
            $sql .= " AND EC_Number LIKE ?";
            $params[] = "%$search_term%";
            break;
        case 'ligand_name':
            $sql .= " AND (Ligand_Name LIKE ? OR Ligand_ID LIKE ?)";
            $params[] = "%$search_term%";
            $params[] = "%$search_term%";
            break;
        case 'enzyme_name':
            $sql .= " AND (Recommended_Name LIKE ? OR Systematic_Name LIKE ?)";
            $params[] = "%$search_term%";
            $params[] = "%$search_term%";
            break;
        default:
            $sql .= " AND PDB_ID LIKE ?";
            $params[] = "%$search_term%";
    }
}

$sql .= " ORDER BY PDB_ID LIMIT 100";

// Execute query
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Search failed: " . $e->getMessage());
}

// Function to clean up data display
function cleanDisplay($text) {
    if (empty($text)) return '';
    $text = htmlspecialchars($text);
    // Remove placeholder text
    $text = str_replace(['SYSTEMATIC_NAME', 'SYNONYMS'], '', $text);
    return trim($text);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Search Results - ProteinBindDB</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary: #1a73e8;
            --primary-dark: #0d47a1;
            --secondary: #5f6368;
            --accent: #34a853;
            --light-bg: #f8f9fa;
            --border: #e0e0e0;
            --card-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            --hover-shadow: 0 4px 20px rgba(0, 0, 0, 0.12);
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background-color: #fafafa;
            color: #333;
            line-height: 1.5;
        }
        
        .navbar {
            background: white;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            border-bottom: 1px solid var(--border);
        }
        
        .search-header {
            background: linear-gradient(135deg, #1a73e8 0%, #0d47a1 100%);
            color: white;
            padding: 2.5rem 0;
        }
        
        .result-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 12px;
            box-shadow: var(--card-shadow);
            margin-bottom: 1.5rem;
            transition: all 0.3s ease;
            overflow: hidden;
        }
        
        .result-card:hover {
            box-shadow: var(--hover-shadow);
            transform: translateY(-2px);
            border-color: var(--primary);
        }
        
        .card-header {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-bottom: 1px solid var(--border);
            padding: 1.25rem 1.5rem;
        }
        
        .pdb-badge {
            background: var(--primary);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.9rem;
            letter-spacing: 0.5px;
        }
        
        .protein-title {
            color: var(--primary-dark);
            font-weight: 600;
            font-size: 1.1rem;
            margin: 0;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            padding: 1.5rem;
        }
        
        .info-item {
            display: flex;
            flex-direction: column;
        }
        
        .info-label {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--secondary);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.25rem;
        }
        
        .info-value {
            font-weight: 500;
            color: #333;
        }
        
        .badge-sm {
            font-size: 0.7rem;
            padding: 0.25rem 0.5rem;
        }
        
        .section {
            border-top: 1px solid var(--border);
            padding: 1.25rem 1.5rem;
        }
        
        .section-title {
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--secondary);
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .section-title i {
            color: var(--primary);
        }
        
        .ligand-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 0.75rem;
        }
        
        .ligand-card {
            background: var(--light-bg);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 0.75rem;
            font-size: 0.85rem;
        }
        
        .ligand-id {
            font-weight: 600;
            color: var(--primary);
            margin-bottom: 0.25rem;
        }
        
        .ligand-name {
            color: var(--secondary);
            font-size: 0.8rem;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 1rem;
        }
        
        .stat-item {
            text-align: center;
            padding: 0.75rem;
            background: var(--light-bg);
            border-radius: 8px;
            border: 1px solid var(--border);
        }
        
        .stat-number {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 0.25rem;
        }
        
        .stat-label {
            font-size: 0.75rem;
            color: var(--secondary);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        
        .btn-sm {
            padding: 0.4rem 0.8rem;
            font-size: 0.8rem;
            border-radius: 6px;
        }
        
        .text-truncate-3 {
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .empty-state {
            color: #6c757d;
            font-style: italic;
            padding: 0.5rem 0;
        }
        
        .search-meta {
            background: white;
            border-radius: 8px;
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
            border: 1px solid var(--border);
        }
        
        @media (max-width: 768px) {
            .info-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
                padding: 1rem;
            }
            
            .ligand-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .action-buttons {
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg">
        <div class="container">
            <a class="navbar-brand fw-bold text-primary" href="index.html">
                <i class="fas fa-dna me-2"></i>ProteinBindDB
            </a>
        </div>
    </nav>

    <!-- Search Header -->
    <div class="search-header">
        <div class="container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-3">
                    <li class="breadcrumb-item">
                        <a href="index.html" class="text-white-50 text-decoration-none">
                            <i class="fas fa-home me-1"></i>Home
                        </a>
                    </li>
                    <li class="breadcrumb-item active text-white">Search Results</li>
                </ol>
            </nav>
            
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <h1 class="h3 mb-2 fw-semibold">Search Results</h1>
                    <p class="mb-0 text-white-80">
                        <span class="fw-medium"><?= count($results) ?> structures found</span> 
                        for <span class="fw-medium">"<?= htmlspecialchars($search_term) ?>"</span>
                        in <span class="badge bg-light text-dark"><?= ucfirst(str_replace('_', ' ', $search_type)) ?></span>
                    </p>
                </div>
                <a href="index.html" class="btn btn-outline-light btn-sm">
                    <i class="fas fa-arrow-left me-1"></i>New Search
                </a>
            </div>
        </div>
    </div>

    <!-- Results Section -->
    <div class="container py-4">
        <!-- Search Meta -->
        <div class="search-meta">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <div class="d-flex align-items-center gap-3">
                        <div class="bg-primary rounded p-2">
                            <i class="fas fa-database text-white"></i>
                        </div>
                        <div>
                            <h6 class="mb-1">Query Results</h6>
                            <p class="mb-0 text-muted small">
                                Showing protein structures from comprehensive binding database
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 text-md-end">
                    <div class="dropdown">
                        <button class="btn btn-outline-primary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <i class="fas fa-download me-1"></i>Export Results
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item small" href="#"><i class="fas fa-file-code me-2"></i>JSON Format</a></li>
                            <li><a class="dropdown-item small" href="#"><i class="fas fa-file-csv me-2"></i>CSV Format</a></li>
                            <li><a class="dropdown-item small" href="#"><i class="fas fa-file-alt me-2"></i>XML Format</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <?php if (count($results) > 0): ?>
            <div class="row">
                <?php foreach ($results as $entry): ?>
                    <div class="col-12 mb-3">
                        <div class="result-card">
                            <!-- Card Header -->
                            <div class="card-header">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="pdb-badge"><?= htmlspecialchars($entry['PDB_ID']) ?></span>
                                        <div>
                                            <h3 class="protein-title">
                                                <?= !empty($entry['Recommended_Name']) ? 
                                                    cleanDisplay($entry['Recommended_Name']) : 
                                                    'Unnamed Protein' ?>
                                            </h3>
                                        </div>
                                    </div>
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                            <i class="fas fa-ellipsis-v"></i>
                                        </button>
                                        <ul class="dropdown-menu">
                                            <li><a class="dropdown-item small" href="#"><i class="fas fa-eye me-2"></i>View Details</a></li>
                                            <li><a class="dropdown-item small" href="#"><i class="fas fa-download me-2"></i>Download Data</a></li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li><a class="dropdown-item small" href="https://www.rcsb.org/structure/<?= htmlspecialchars($entry['PDB_ID']) ?>" target="_blank">
                                                <i class="fas fa-external-link-alt me-2"></i>View in PDB
                                            </a></li>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <!-- Basic Information -->
                            <div class="info-grid">
                                <?php if (!empty($entry['EC_Number'])): ?>
                                <div class="info-item">
                                    <span class="info-label">EC Number</span>
                                    <span class="info-value">
                                        <span class="badge bg-primary badge-sm"><?= htmlspecialchars($entry['EC_Number']) ?></span>
                                    </span>
                                </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($entry['UniProt_ID']) && $entry['UniProt_ID'] !== 'Not found'): ?>
                                <div class="info-item">
                                    <span class="info-label">UniProt ID</span>
                                    <span class="info-value">
                                        <span class="badge bg-secondary badge-sm"><?= htmlspecialchars($entry['UniProt_ID']) ?></span>
                                    </span>
                                </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($entry['Systematic_Name']) && $entry['Systematic_Name'] !== 'SYSTEMATIC_NAME'): ?>
                                <div class="info-item">
                                    <span class="info-label">Systematic Name</span>
                                    <span class="info-value small"><?= cleanDisplay($entry['Systematic_Name']) ?></span>
                                </div>
                                <?php endif; ?>
                                
                                <div class="info-item">
                                    <span class="info-label">Source</span>
                                    <span class="info-value small">Protein Data Bank</span>
                                </div>
                            </div>

                            <!-- Ligands Section -->
                            <?php if (!empty($entry['Ligand_Name']) && $entry['Ligand_Name'] !== 'No ligands'): ?>
                            <div class="section">
                                <h6 class="section-title">
                                    <i class="fas fa-pills"></i>Bound Ligands
                                </h6>
                                <div class="ligand-grid">
                                    <?php
                                    $ligands = explode(' | ', $entry['Ligand_Name']);
                                    $ligand_ids = isset($entry['Ligand_ID']) ? explode(' | ', $entry['Ligand_ID']) : [];
                                    foreach ($ligands as $index => $ligand) {
                                        $ligand_id = $ligand_ids[$index] ?? $ligand;
                                        if ($ligand_id !== 'No ligands') {
                                            echo '
                                            <div class="ligand-card">
                                                <div class="ligand-id">' . htmlspecialchars($ligand_id) . '</div>
                                                <div class="ligand-name text-truncate-3">' . htmlspecialchars($ligand) . '</div>
                                            </div>';
                                        }
                                    }
                                    ?>
                                </div>
                            </div>
                            <?php endif; ?>

                            <!-- Structure Statistics -->
                            <div class="section">
                                <h6 class="section-title">
                                    <i class="fas fa-chart-bar"></i>Structure Information
                                </h6>
                                <div class="stats-grid">
                                    <?php if (!empty($entry['Chains_Count'])): ?>
                                    <div class="stat-item">
                                        <div class="stat-number"><?= htmlspecialchars($entry['Chains_Count']) ?></div>
                                        <div class="stat-label">Chains</div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($entry['Binding_Partners_Count'])): ?>
                                    <div class="stat-item">
                                        <div class="stat-number"><?= htmlspecialchars($entry['Binding_Partners_Count']) ?></div>
                                        <div class="stat-label">Binding Partners</div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($entry['Total_Ligands'])): ?>
                                    <div class="stat-item">
                                        <div class="stat-number"><?= htmlspecialchars($entry['Total_Ligands']) ?></div>
                                        <div class="stat-label">Total Ligands</div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <div class="stat-item">
                                        <div class="stat-number">
                                            <i class="fas fa-check text-success"></i>
                                        </div>
                                        <div class="stat-label">Verified</div>
                                    </div>
                                </div>
                            </div>

                            <!-- Biochemical Data -->
                            <div class="section">
                                <h6 class="section-title">
                                    <i class="fas fa-flask"></i>Biochemical Properties
                                </h6>
                                <div class="row g-3">
                                    <?php if (!empty($entry['Activating_Compound']) && $entry['Activating_Compound'] !== 'No activators'): ?>
                                    <div class="col-md-6">
                                        <div class="info-item">
                                            <span class="info-label">Activators</span>
                                            <span class="info-value small text-truncate-3">
                                                <?= nl2br(cleanDisplay($entry['Activating_Compound'])) ?>
                                            </span>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($entry['Inhibitor']) && $entry['Inhibitor'] !== 'No inhibitors'): ?>
                                    <div class="col-md-6">
                                        <div class="info-item">
                                            <span class="info-label">Inhibitors</span>
                                            <span class="info-value small text-truncate-3">
                                                <?= nl2br(cleanDisplay($entry['Inhibitor'])) ?>
                                            </span>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($entry['Natural_Substrates_Products']) && $entry['Natural_Substrates_Products'] !== 'SYNONYMS'): ?>
                                    <div class="col-12">
                                        <div class="info-item">
                                            <span class="info-label">Natural Substrates/Products</span>
                                            <span class="info-value small">
                                                <?= nl2br(cleanDisplay($entry['Natural_Substrates_Products'])) ?>
                                            </span>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Action Buttons -->
                            <div class="section bg-light">
                                <div class="action-buttons">
                                    <button class="btn btn-primary btn-sm view-details-btn" data-pdb="<?= htmlspecialchars($entry['PDB_ID']) ?>">
                                        <i class="fas fa-eye me-1"></i>View Full Details
                                    </button>
                                    <button class="btn btn-outline-primary btn-sm analyze-btn" data-pdb="<?= htmlspecialchars($entry['PDB_ID']) ?>">
                                        <i class="fas fa-chart-line me-1"></i>Analyze Structure
                                    </button>
                                    <a href="https://www.rcsb.org/structure/<?= htmlspecialchars($entry['PDB_ID']) ?>" 
                                       target="_blank" class="btn btn-outline-secondary btn-sm">
                                        <i class="fas fa-external-link-alt me-1"></i>RCSB PDB
                                    </a>
                                    <button class="btn btn-outline-secondary btn-sm">
                                        <i class="fas fa-download me-1"></i>Export
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <div class="empty-state-icon mb-3">
                    <i class="fas fa-search fa-3x text-muted"></i>
                </div>
                <h4 class="text-muted mb-3">No Results Found</h4>
                <p class="text-muted mb-4">We couldn't find any structures matching your search criteria.</p>
                <a href="index.html" class="btn btn-primary">
                    <i class="fas fa-search me-2"></i>Try New Search
                </a>
            </div>
        <?php endif; ?>
        
        <!-- Results Footer -->
        <?php if (count($results) > 0): ?>
        <div class="row mt-4">
            <div class="col-12">
                <div class="alert alert-light border">
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="small">
                            <i class="fas fa-info-circle text-primary me-2"></i>
                            Displaying <strong><?= count($results) ?></strong> structures. 
                            <?php if (count($results) >= 100): ?>
                            Results limited to first 100 entries. Refine your search for more specific results.
                            <?php endif; ?>
                        </div>
                        <button class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-download me-1"></i> Export All
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <p class="mb-0 small">&copy; 2025 ProteinBindDB. by KHU🐝, PANDA, DEVIL, TUSHI_BRO .</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="#" class="text-white-50 me-3 small">Documentation</a>
                    <a href="#" class="text-white-50 me-3 small">API</a>
                    <a href="#" class="text-white-50 small">Contact</a>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Enhanced button interactions
        document.querySelectorAll('.view-details-btn, .analyze-btn').forEach(button => {
            button.addEventListener('click', function() {
                const originalText = this.innerHTML;
                this.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Loading...';
                this.disabled = true;
                
                setTimeout(() => {
                    this.innerHTML = originalText;
                    this.disabled = false;
                    const pdbId = this.dataset.pdb;
                    // In a real application, this would open a detailed view
                    console.log('Opening details for:', pdbId);
                }, 1500);
            });
        });

        // Add smooth animations
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.result-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                card.style.transition = 'all 0.5s ease';
                
                setTimeout(() => {
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });
    </script>
</body>
</html>