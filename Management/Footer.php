            </div> <!-- /.admin-body-content -->
        </div> <!-- /.admin-main -->
    </div> <!-- /.admin-container -->

    <!-- jQuery 3.6+ -->
    <script src="../assets/vendor/jquery/jquery.min.js"></script>
    <!-- Bootstrap 5 Bundle JS -->
    <script src="../assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
    <!-- DataTables JS & Bootstrap 5 Integration -->
    <script src="../assets/vendor/datatables/jquery.dataTables.min.js"></script>
    <script src="../assets/vendor/datatables/dataTables.bootstrap5.min.js"></script>
    <script src="../assets/vendor/datatables/dataTables.responsive.min.js"></script>
    <script src="../assets/vendor/datatables/responsive.bootstrap5.min.js"></script>
    <!-- Select2 JS -->
    <script src="../assets/vendor/select2/select2.min.js"></script>

    <script>
        $(document).ready(function() {
            // Enable Bootstrap 5 Tooltips globally (including DataTables pages & modals)
            if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
                new bootstrap.Tooltip(document.body, {
                    selector: '[data-bs-toggle="tooltip"]',
                    trigger: 'hover'
                });
            }

            // Configure Alertify Defaults
            if (typeof alertify !== 'undefined') {
                alertify.set('notifier', 'position', 'top-right');
                alertify.set('notifier', 'delay', 3);
            }

            // Mobile Sidebar Toggle
            $('#sidebarToggle, #sidebarOverlay, #sidebarClose').on('click', function(e) {
                e.preventDefault();
                $('#adminSidebar').toggleClass('show');
                $('#sidebarOverlay').toggleClass('show');
            });

            // Highlight Active Nav Link
            var currentFile = window.location.pathname.split('/').pop().split('?')[0];
            if (!currentFile || currentFile === '' || currentFile === 'index.php') {
                currentFile = 'index.php';
            }
            $('.sidebar-nav .nav-link').each(function() {
                var target = $(this).attr('data-nav') || $(this).attr('href');
                if (target && target === currentFile) {
                    $('.sidebar-nav .nav-link').removeClass('active');
                    $(this).addClass('active');
                }
            });

            // ─── Global Live Search with AJAX Debouncer ─────────
            var searchDebounceTimer;
            var $searchInput = $('#globalAdminSearch');
            var $searchResults = $('#globalSearchResults');
            var $searchResultsContent = $('#searchResultsContent');
            var $clearBtn = $('#searchClearBtn');

            $searchInput.on('input', function() {
                var query = $(this).val().trim();
                
                // Show/hide clear button
                if (query.length > 0) {
                    $clearBtn.show();
                } else {
                    $clearBtn.hide();
                    $searchResults.hide();
                }

                // Filter on-page DataTable if present
                var queryLower = query.toLowerCase();
                if ($.fn.DataTable && $.fn.DataTable.isDataTable('#productTable')) {
                    $('#productTable').DataTable().search(queryLower).draw();
                } else if ($.fn.DataTable && $.fn.DataTable.isDataTable('#categoryTable')) {
                    $('#categoryTable').DataTable().search(queryLower).draw();
                } else if ($.fn.DataTable && $.fn.DataTable.isDataTable('#ordersTable')) {
                    $('#ordersTable').DataTable().search(queryLower).draw();
                } else if ($.fn.DataTable && $.fn.DataTable.isDataTable('#customerTable')) {
                    $('#customerTable').DataTable().search(queryLower).draw();
                } else if ($.fn.DataTable && $.fn.DataTable.isDataTable('#adminsTable')) {
                    $('#adminsTable').DataTable().search(queryLower).draw();
                }

                clearTimeout(searchDebounceTimer);
                if (query.length >= 1) {
                    searchDebounceTimer = setTimeout(function() {
                        performGlobalSearch(query);
                    }, 220);
                } else {
                    $searchResults.hide();
                }
            });

            // Clear Search Input
            $clearBtn.on('click', function() {
                $searchInput.val('').trigger('input').focus();
            });

            // Close search results when clicking outside
            $(document).on('click', function(e) {
                if (!$(e.target).closest('.header-search-wrap').length) {
                    $searchResults.hide();
                }
            });

            // Re-open results on input focus if query exists
            $searchInput.on('focus', function() {
                if ($(this).val().trim().length >= 1 && $searchResultsContent.children().length > 0) {
                    $searchResults.show();
                }
            });

            function performGlobalSearch(query) {
                $.ajax({
                    url: 'SearchOperations.php',
                    type: 'GET',
                    data: { q: query },
                    dataType: 'json',
                    success: function(response) {
                        if (response.status === 'success') {
                            renderSearchResults(response.results, query);
                        }
                    },
                    error: function() {
                        $searchResults.hide();
                    }
                });
            }

            function renderSearchResults(data, query) {
                var html = '';
                var totalFound = 0;

                // 1. Navigation Pages
                if (data.pages && data.pages.length > 0) {
                    totalFound += data.pages.length;
                    html += '<div class="search-section-header"><i class="fas fa-compass me-1"></i> Quick Navigation</div>';
                    data.pages.forEach(function(item) {
                        html += '<a href="' + item.url + '" class="search-result-row">' +
                                    '<div class="search-result-icon"><i class="' + item.icon + '"></i></div>' +
                                    '<div class="search-result-info">' +
                                        '<div class="search-result-title">' + highlightMatch(item.title, query) + '</div>' +
                                        '<div class="search-result-sub">' + item.category + '</div>' +
                                    '</div>' +
                                    '<i class="fas fa-chevron-right text-muted small"></i>' +
                                '</a>';
                    });
                }

                // 2. Products
                if (data.products && data.products.length > 0) {
                    totalFound += data.products.length;
                    html += '<div class="search-section-header"><i class="fas fa-boxes me-1"></i> Products Catalog</div>';
                    data.products.forEach(function(item) {
                        html += '<a href="' + item.url + '" class="search-result-row">' +
                                    '<img src="' + item.image + '" class="search-result-img" onerror="this.src=\'../assets/images/favicon.png\'">' +
                                    '<div class="search-result-info">' +
                                        '<div class="search-result-title">' + highlightMatch(item.name, query) + '</div>' +
                                        '<div class="search-result-sub">' + item.category + '</div>' +
                                    '</div>' +
                                    '<div class="search-result-price">' + item.price + '</div>' +
                                '</a>';
                    });
                }

                // 3. Orders
                if (data.orders && data.orders.length > 0) {
                    totalFound += data.orders.length;
                    html += '<div class="search-section-header"><i class="fas fa-shopping-bag me-1"></i> Customer Orders</div>';
                    data.orders.forEach(function(item) {
                        html += '<a href="' + item.url + '" class="search-result-row">' +
                                    '<div class="search-result-icon"><i class="fas fa-receipt"></i></div>' +
                                    '<div class="search-result-info">' +
                                        '<div class="search-result-title">Order #' + item.id + ' • ' + highlightMatch(item.name, query) + '</div>' +
                                        '<div class="search-result-sub">' + item.phone + ' • ' + item.date + '</div>' +
                                    '</div>' +
                                    '<div class="text-end">' +
                                        '<div class="search-result-price">' + item.price + '</div>' +
                                        '<span class="badge-custom badge-category" style="font-size: 0.65rem;">' + item.status + '</span>' +
                                    '</div>' +
                                '</a>';
                    });
                }

                // 4. Users
                if (data.users && data.users.length > 0) {
                    totalFound += data.users.length;
                    html += '<div class="search-section-header"><i class="fas fa-users me-1"></i> Customers & Users</div>';
                    data.users.forEach(function(item) {
                        html += '<a href="' + item.url + '" class="search-result-row">' +
                                    '<div class="search-result-icon"><i class="far fa-user"></i></div>' +
                                    '<div class="search-result-info">' +
                                        '<div class="search-result-title">' + highlightMatch(item.name, query) + '</div>' +
                                        '<div class="search-result-sub">' + item.email + '</div>' +
                                    '</div>' +
                                    '<span class="badge-custom badge-admin" style="font-size: 0.65rem;">' + item.role + '</span>' +
                                '</a>';
                    });
                }

                // 5. Messages
                if (data.messages && data.messages.length > 0) {
                    totalFound += data.messages.length;
                    html += '<div class="search-section-header"><i class="far fa-envelope me-1"></i> Messages & Inquiries</div>';
                    data.messages.forEach(function(item) {
                        html += '<a href="' + item.url + '" class="search-result-row">' +
                                    '<div class="search-result-icon"><i class="fas fa-comment-dots"></i></div>' +
                                    '<div class="search-result-info">' +
                                        '<div class="search-result-title">' + highlightMatch(item.name, query) + '</div>' +
                                        '<div class="search-result-sub">' + item.message + '</div>' +
                                    '</div>' +
                                    '<span class="text-muted small" style="font-size: 0.7rem;">' + item.date + '</span>' +
                                '</a>';
                    });
                }

                if (totalFound === 0) {
                    html = '<div class="text-center py-4 text-muted small">' +
                               '<i class="fas fa-search fa-2x mb-2 opacity-50"></i>' +
                               '<p class="m-0">No matching products, orders, or records found for "<strong>' + $("<div>").text(query).html() + '</strong>"</p>' +
                           '</div>';
                }

                $searchResultsContent.html(html);
                $searchResults.show();
            }

            function highlightMatch(text, query) {
                if (!text) return '';
                var regex = new RegExp('(' + query.replace(/[-\/\\^$*+?.()|[\]{}]/g, '\\$&') + ')', 'gi');
                return text.replace(regex, '<mark style="background: #fef08a; padding: 0 2px; border-radius: 2px;">$1</mark>');
            }
        });
    </script>
</body>
</html>
