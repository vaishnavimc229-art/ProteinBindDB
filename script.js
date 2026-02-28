// ProteinBindDB - Modern Database JavaScript
class ProteinBindDB {
    constructor() {
        this.init();
    }

    init() {
        document.addEventListener('DOMContentLoaded', () => {
            this.initializeSearch();
            this.initializeUI();
            this.initializeDataTables();
            this.initializeExport();
            this.initializeVisualizations();
        });
    }

    // Search functionality
    initializeSearch() {
        // Search type selection
        const searchOptions = document.querySelectorAll('.search-option-btn');
        searchOptions.forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                this.setSearchType(btn.dataset.type);
            });
        });

        // Example search chips
        const exampleChips = document.querySelectorAll('.example-chip');
        exampleChips.forEach(chip => {
            chip.addEventListener('click', () => {
                this.fillSearchExample(chip.dataset.search, chip.dataset.type);
            });
        });

        // Advanced search toggle
        const advancedToggle = document.getElementById('advancedSearchToggle');
        if (advancedToggle) {
            advancedToggle.addEventListener('click', this.toggleAdvancedSearch);
        }

        // Real-time search suggestions
        const searchInput = document.querySelector('input[name="search_term"]');
        if (searchInput) {
            this.initializeSearchSuggestions(searchInput);
        }
    }

    setSearchType(type) {
        // Update active button
        document.querySelectorAll('.search-option-btn').forEach(btn => {
            btn.classList.remove('active');
        });
        document.querySelector(`[data-type="${type}"]`).classList.add('active');

        // Update hidden input
        const searchTypeInput = document.getElementById('searchType');
        if (searchTypeInput) {
            searchTypeInput.value = type;
        }

        // Update placeholder text
        const searchInput = document.querySelector('input[name="search_term"]');
        if (searchInput) {
            const placeholders = {
                'pdb_id': 'Enter PDB ID (e.g., 1C64, 101M)...',
                'uniprot_id': 'Enter UniProt ID (e.g., P00720, P02185)...',
                'ec_number': 'Enter EC Number (e.g., 3.2.1.17, 1.11.1)...',
                'ligand_name': 'Enter Ligand Name (e.g., HEM, BME, NAD+)...',
                'enzyme_name': 'Enter Enzyme Name...'
            };
            searchInput.placeholder = placeholders[type] || 'Search...';
        }
    }

    fillSearchExample(term, type) {
        const searchInput = document.querySelector('input[name="search_term"]');
        if (searchInput) {
            searchInput.value = term;
            this.setSearchType(type);
            
            // Auto-submit if on search page
            if (window.location.pathname.includes('search.php')) {
                document.getElementById('searchForm').submit();
            }
        }
    }

    initializeSearchSuggestions(input) {
        let timeout;
        input.addEventListener('input', () => {
            clearTimeout(timeout);
            timeout = setTimeout(() => {
                this.fetchSearchSuggestions(input.value);
            }, 300);
        });
    }

    async fetchSearchSuggestions(query) {
        if (query.length < 2) return;

        try {
            // This would be replaced with actual API calls
            console.log('Fetching suggestions for:', query);
            
            // Simulated API response
            const suggestions = await this.simulateSuggestions(query);
            this.displaySearchSuggestions(suggestions);
        } catch (error) {
            console.error('Error fetching suggestions:', error);
        }
    }

    simulateSuggestions(query) {
        return new Promise((resolve) => {
            setTimeout(() => {
                const sampleSuggestions = [
                    { value: '1C64', type: 'pdb_id', category: 'PDB Structure' },
                    { value: 'P00720', type: 'uniprot_id', category: 'UniProt Entry' },
                    { value: '3.2.1.17', type: 'ec_number', category: 'Enzyme' },
                    { value: 'Lysozyme', type: 'enzyme_name', category: 'Protein' }
                ].filter(item => 
                    item.value.toLowerCase().includes(query.toLowerCase())
                );
                resolve(sampleSuggestions);
            }, 200);
        });
    }

    displaySearchSuggestions(suggestions) {
        // Implementation for showing suggestion dropdown
        console.log('Display suggestions:', suggestions);
    }

    // UI Enhancements
    initializeUI() {
        // Loading states for buttons
        this.initializeLoadingStates();
        
        // Smooth scrolling
        this.initializeSmoothScroll();
        
        // Tooltips and popovers
        this.initializeTooltips();
        
        // Animation on scroll
        this.initializeScrollAnimations();
    }

    initializeLoadingStates() {
        document.addEventListener('submit', (e) => {
            const form = e.target;
            const submitBtn = form.querySelector('button[type="submit"]');
            
            if (submitBtn) {
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Processing...';
                submitBtn.disabled = true;

                // Re-enable after 10 seconds (safety net)
                setTimeout(() => {
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }, 10000);
            }
        });
    }

    initializeSmoothScroll() {
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    }

    initializeTooltips() {
        // Initialize Bootstrap tooltips if available
        if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        }
    }

    initializeScrollAnimations() {
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry, index) => {
                if (entry.isIntersecting) {
                    setTimeout(() => {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }, index * 100);
                    observer.unobserve(entry.target);
                }
            });
        }, observerOptions);

        // Observe animated elements
        const animatedElements = document.querySelectorAll('.card, .result-item, .feature-item');
        animatedElements.forEach(element => {
            element.style.opacity = '0';
            element.style.transform = 'translateY(20px)';
            element.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
            observer.observe(element);
        });
    }

    // Data table functionality
    initializeDataTables() {
        const tables = document.querySelectorAll('.table[data-sortable="true"]');
        tables.forEach(table => {
            this.makeTableSortable(table);
        });
    }

    makeTableSortable(table) {
        const headers = table.querySelectorAll('th[data-sort]');
        headers.forEach(header => {
            header.style.cursor = 'pointer';
            header.addEventListener('click', () => {
                this.sortTable(table, header.cellIndex, header.dataset.sort);
            });
        });
    }

    sortTable(table, column, type) {
        const tbody = table.querySelector('tbody');
        const rows = Array.from(tbody.querySelectorAll('tr'));
        const isNumeric = type === 'numeric';
        const isDate = type === 'date';

        rows.sort((a, b) => {
            let aValue = a.cells[column].textContent.trim();
            let bValue = b.cells[column].textContent.trim();

            if (isNumeric) {
                aValue = parseFloat(aValue) || 0;
                bValue = parseFloat(bValue) || 0;
                return aValue - bValue;
            } else if (isDate) {
                aValue = new Date(aValue);
                bValue = new Date(bValue);
                return aValue - bValue;
            } else {
                return aValue.localeCompare(bValue);
            }
        });

        // Clear and re-append sorted rows
        while (tbody.firstChild) {
            tbody.removeChild(tbody.firstChild);
        }
        rows.forEach(row => tbody.appendChild(row));
    }

    // Export functionality
    initializeExport() {
        const exportButtons = document.querySelectorAll('.export-btn');
        exportButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                const format = btn.dataset.format;
                this.exportData(format);
            });
        });
    }

    exportData(format) {
        // Get current search results or selected data
        const data = this.getExportData();
        
        switch (format) {
            case 'json':
                this.downloadJSON(data);
                break;
            case 'csv':
                this.downloadCSV(data);
                break;
            case 'xml':
                this.downloadXML(data);
                break;
            default:
                console.warn('Unsupported export format:', format);
        }
    }

    getExportData() {
        // This would collect the current view data for export
        // For now, return sample data structure
        return {
            query: document.querySelector('input[name="search_term"]')?.value || '',
            results: [],
            timestamp: new Date().toISOString(),
            version: '1.0'
        };
    }

    downloadJSON(data) {
        const blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' });
        this.downloadBlob(blob, 'proteinbinddb-export.json');
    }

    downloadCSV(data) {
        // Convert data to CSV format
        const csv = this.convertToCSV(data);
        const blob = new Blob([csv], { type: 'text/csv' });
        this.downloadBlob(blob, 'proteinbinddb-export.csv');
    }

    downloadXML(data) {
        // Convert data to XML format
        const xml = this.convertToXML(data);
        const blob = new Blob([xml], { type: 'application/xml' });
        this.downloadBlob(blob, 'proteinbinddb-export.xml');
    }

    downloadBlob(blob, filename) {
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    }

    convertToCSV(data) {
        // Basic CSV conversion implementation
        const headers = ['PDB_ID', 'UniProt_ID', 'EC_Number', 'Recommended_Name'];
        const rows = data.results.map(item => [
            item.PDB_ID,
            item.UniProt_ID,
            item.EC_Number,
            `"${item.Recommended_Name}"`
        ]);
        
        return [headers.join(','), ...rows.map(row => row.join(','))].join('\n');
    }

    convertToXML(data) {
        // Basic XML conversion implementation
        return `<?xml version="1.0" encoding="UTF-8"?>
<proteinbinddb>
    <query>${data.query}</query>
    <timestamp>${data.timestamp}</timestamp>
    <results>
        ${data.results.map(item => this.objectToXML(item, 'result')).join('')}
    </results>
</proteinbinddb>`;
    }

    objectToXML(obj, tag) {
        const entries = Object.entries(obj).map(([key, value]) => 
            `<${key}>${value}</${key}>`
        );
        return `<${tag}>${entries.join('')}</${tag}>`;
    }

    // Visualization placeholder
    initializeVisualizations() {
        const visualizeButtons = document.querySelectorAll('.visualize-btn');
        visualizeButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                const pdbId = btn.dataset.pdb;
                this.visualizeStructure(pdbId);
            });
        });
    }

    visualizeStructure(pdbId) {
        // Placeholder for 3D molecular visualization
        console.log('Visualizing PDB structure:', pdbId);
        
        // This would integrate with a molecular viewer like 3Dmol.js or Mol*
        alert(`3D visualization for ${pdbId} would open here. Integration with molecular viewers required.`);
    }

    // Utility functions
    debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }

    formatLigandInfo(ligandData) {
        if (!ligandData || ligandData === 'No ligands') return null;
        
        const ligands = ligandData.split(' | ');
        return ligands.map(ligand => ({
            id: ligand.split(' ')[0],
            name: ligand,
            inchi: '', // Would be fetched from database
            pubchem: '' // Would be fetched from database
        }));
    }

    validatePDBId(pdbId) {
        return /^[1-9][A-Z0-9]{3}$/i.test(pdbId);
    }

    validateUniProtId(uniprotId) {
        return /^[OPQ][0-9][A-Z0-9]{3}[0-9]|[A-NR-Z][0-9]([A-Z][A-Z0-9]{2}[0-9]){1,2}$/i.test(uniprotId);
    }

    validateECNumber(ecNumber) {
        return /^\d+\.\d+\.\d+\.\d+$/.test(ecNumber);
    }
}

// Chemical utility functions
const ChemicalUtils = {
    validateSMILES: function(smiles) {
        // Basic SMILES validation
        return smiles && /^[A-Za-z0-9@+\-\[\]\(\)=#\\\/:]+$/.test(smiles);
    },
    
    validateInChI: function(inchi) {
        // Basic InChI validation
        return inchi && inchi.startsWith('InChI=');
    },
    
    formatChemicalInfo: function(chemical) {
        return {
            name: chemical.name || 'Unknown Compound',
            smiles: chemical.smiles || 'Not available',
            inchi: chemical.inchi || 'Not available',
            inchiKey: chemical.inchiKey || 'Not available',
            pubchem: chemical.pubchem_id ? `CID:${chemical.pubchem_id}` : 'Not available',
            molecularWeight: chemical.molecular_weight || 'Not calculated'
        };
    },
    
    calculateMolecularWeight: function(formula) {
        // Basic molecular weight calculation from formula
        // This is a simplified implementation
        const weights = {
            'H': 1.008, 'C': 12.011, 'N': 14.007, 'O': 15.999,
            'P': 30.974, 'S': 32.06, 'F': 18.998, 'Cl': 35.45,
            'Br': 79.904, 'I': 126.90
        };
        
        let total = 0;
        const matches = formula.match(/([A-Z][a-z]*)(\d*)/g) || [];
        
        matches.forEach(match => {
            const element = match.replace(/\d/g, '');
            const count = match.replace(/[A-Za-z]/g, '') || '1';
            if (weights[element]) {
                total += weights[element] * parseInt(count);
            }
        });
        
        return total || null;
    }
};

// Initialize the application
const proteinBindDB = new ProteinBindDB();

// Make utilities globally available
window.ProteinBindDB = proteinBindDB;
window.ChemicalUtils = ChemicalUtils;

// Export for module systems
if (typeof module !== 'undefined' && module.exports) {
    module.exports = { ProteinBindDB, ChemicalUtils };
}