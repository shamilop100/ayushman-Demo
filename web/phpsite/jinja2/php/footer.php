{#- Converted from admin/footer.php by tools/port/php2jinja.py. Do not edit: convert again. #}
{% if truthy((not truthy(isset(php.ROOT_URI)))) %}{% include resolve(cat('/', '/constant-values.php'), '') %}{% endif %}	<!--   Core JS Files   -->







	<script src="{{ php.ROOT_URI }}/assets/js/bootstrap.min.js" type="text/javascript"></script>
	<script src="{{ php.ROOT_URI }}/assets/js/material.min.js" type="text/javascript"></script>

	<!--  Charts Plugin -->
	<script src="{{ php.ROOT_URI }}/assets/js/chartist.min.js"></script>
	<!--  Dynamic Elements plugin -->
	<script src="{{ php.ROOT_URI }}/assets/js/arrive.min.js"></script>
	<!--  PerfectScrollbar Library -->

	<!--  Notifications Plugin    -->
	<!-- <script src="{{ php.ROOT_URI }}/assets/js/bootstrap-notify.js"></script> -->
	<!--  Google Maps Plugin    -->
	<!-- DEMO: Google Maps script removed (no external calls; not used by the Drug section) -->
	<!-- Material Dashboard javascript methods -->
	<script src="{{ php.ROOT_URI }}/assets/js/material-dashboard.js?v=1.2.0"></script>
	<!-- Material Dashboard DEMO methods, don't include it in your project! -->
	
<!--
	<script type="text/javascript">
		$(document).ready(function(){
			$("#myModal").modal('show');
		});
	</script>
-->

	<script type="text/javascript">
		$(document).ready(function() {

			// Javascript method's body can be found in {{ php.ROOT_URI }}/assets/js/demos.js
			demo.initDashboardPageCharts();

		});
	</script>

	<script>
	$('li > a').click(function() {
		$('li').removeClass();
		$(this).parent().addClass('active');
	});

	</script>
	
	<script>
		$('body').scrollspy({ target: '#navbar-example' })
	</script>
	
	<script>
	 $('#edit-modal').on('show.bs.modal', function(e) {

			var $modal = $(this),
				esseyId = e.relatedTarget.id;

			$.ajax({
				cache: false,
				type: 'POST',
				url: 'backend.php',
				data: 'EID=' + essayId,
				success: function(data) {
					$modal.find('.edit-content').html(data);
				}
			});
		})
	</script>

	<script>
		$('[data-toggle="popover"]').popover();
	</script>
	
	<script>
	function addImage(pageURL, title, w=500, h=330) {
		var left = (screen.width / 2)  - (w / 2);
		var top  = (screen.height / 2) - (h / 2);
		var targetWin = window.open(pageURL, title, 'directories=no, titlebar=no, toolbar=no, location=no, status=no, menubar=no, scrollbars=no, resizable=no, width='+w+', height='+h+', top='+top+', left='+left);
		
		}
	</script>
	
	<script>
	function changeImage(pageURL, title, w=500, h=330) {
		var left = (screen.width / 2)  - (w / 2);
		var top  = (screen.height / 2) - (h / 2);
		var targetWin = window.open(pageURL, title, 'directories=no, titlebar=no, toolbar=no, location=no, status=no, menubar=no, scrollbars=no, resizable=no, width='+w+', height='+h+', top='+top+', left='+left);
		
		}
	</script>

	<script>
	function changeHead(pageURL, title, w=700, h=330) {
		var left = (screen.width / 2)  - (w / 2);
		var top  = (screen.height / 2) - (h / 2);
		var targetWin = window.open(pageURL, title, 'directories=no, titlebar=no, toolbar=no, location=no, status=no, menubar=no, scrollbars=no, resizable=no, width='+w+', height='+h+', top='+top+', left='+left);
		
		}
	</script>

	<script>
	function openNotes(pageURL, title, w=700, h=450) {
		var left = (screen.width / 2)  - (w / 2);
		var top  = (screen.height / 2) - (h / 2);
		var targetWin = window.open(pageURL, title, 'directories=no, titlebar=no, toolbar=no, location=no, status=no, menubar=no, scrollbars=no, resizable=no, width='+w+', height='+h+', top='+top+', left='+left);
		
		}
	</script>
	
	<script>

	</script>
</html>