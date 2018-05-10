<?php
global $cbsb;
$services = $cbsb->get( 'services' );
$current_settings = cbsb_current_settings();
?>
<div class="container-fluid">
	<div class="row header">
		<img src="<?php echo CBSB_BASE_URL . 'images/startbooking-logo.svg'; ?>" />
	</div>

	<div class="row start-booking-settings">
		<div class="col col-md-8 xs-col-12">
			<div class="panel panel-default">
				<div class="panel-heading">
					Booking Page
				</div>

				<div class="panel-body">
					<div class="form-group">
						<label for="name" class="col-md-2 control-label">Booking Page</label>
						<div class="col-md-7">
							<select id="booking-page-select">
								<option>Select a page</option>
								<?php
								$current_booking_page = (int) get_option( 'cbsb_booking_page' );
								$pages = get_pages();
								$shortcode_present = false;
								foreach ( $pages as $page ) {
									echo '<option value="' . $page->ID . '" ' . selected( $page->ID, $current_booking_page, false ) . '>' . $page->post_title . '</option>';
									if ( $current_booking_page == $page->ID ) {
										$shortcode_present = ( false === strpos( $page->post_content, '[startbooking]' ) ) ? false : true;
										$post_id = $page->ID;
									}
								}
								?>
							</select>
							<?php
							if ( $current_booking_page && ! $shortcode_present ) {
								echo '<p style="color:red;"><small>The selected page does not have the required "Full Flow" embed. <br/><a href="https://www.startbooking.com/knowledge-base/assigning-a-booking-page-in-wordpress/">Learn More</a></small></p><br/>';
							} else {
								echo '<a href="' . get_permalink( $post_id ) . '" target="_blank">View Page</a>';
							}
							?>
							<p class="tip">This is the page where we have added the <code>[startbooking]</code> shortcode. Customers will be able to book appointments from this page.</p>
						</div>
					</div>
				</div>

			</div>
		</div>
	</div>

	<div class="row start-booking-settings">
		<div class="col col-md-8 xs-col-12">
			<div class="panel panel-default">
				<div class="panel-heading">
					Embed Options
				</div>

				<div class="panel-body">
					<div class="form-group">
						<label for="name" class="col-md-2 control-label">Full Flow</label>
						<div class="col-md-7">
							<code>[startbooking]</code>
							<p class="tip">This shortcode is best used on a page or post and will provide your users with a list of your available services and allow them to book an appointment.</p>
						</div>
					</div>
				</div>

				<div class="panel-body">
					<div class="form-group">
						<label for="name" class="col-md-2 control-label">Quick Checkout</label>
						<div class="col-md-7">
							<code>[startbooking_cta services="4K59oyjEP" ]Button Text[/startbooking_cta]</code>
							<p class="tip">This shortcode is best used when you want the user to go straight to selecting a date and time with a predefined service.</p>
							<p><strong>Options</strong></p>
							<p><code>Button Text</code> - Text that you want on the button.</p>
							<p><code>services</code> - ID of the service you want the user to checkout with.</p>
							<table>
								<tr>
									<th>Service Name</th><th style="text-align:right;">ID</th>
								</tr>
								<?php
								$displayed_services = array();
								foreach ( $services['data']->all_services as $service ) {
									if ( ! in_array( $service->uid, $displayed_services ) ) {
										echo "<tr><td>" . $service->name . "</td><td>" . $service->uid . "</td></tr>";
										$displayed_services[] = $service->uid;
									}
								}
								?>
							</table>

						</div>
					</div>
				</div>

			</div>
		</div>
	</div>

	<div class="row start-booking-settings">
		<div class="col col-md-8 xs-col-12">
			<div class="panel panel-default">
				<div class="panel-heading">
					Display Options
				</div>

				<div class="panel-body">
					<div class="form-group">
						<label for="name" class="col-md-3 control-label">Button Background Color</label>
						<div class="col-md-6">
							<div id="colorBgSelector">
								<div style="background-color: #<?php echo $current_settings['btn_bg_color']; ?>"></div>
							</div>
						</div>
					</div>
				</div>

				<div class="panel-body">
					<div class="form-group">
						<label for="name" class="col-md-3 control-label">Button Text Color</label>
						<div class="col-md-6">
							<div id="colorTextSelector">
								<div style="background-color: #<?php echo $current_settings['btn_txt_color']; ?>"></div>
							</div>
						</div>
						<div class="col-md-3">
							<a class="btn btn-primary pull-right" id="save_colors">Update Colors</a>
						</div>
					</div>
				</div>

			</div>
		</div>
	</div>

	<div class="row start-booking-settings">
		<div class="col col-md-8 xs-col-12">
			<div class="panel panel-default">
				<div class="panel-heading">
					Expedited Booking
				</div>

				<div class="panel-body">
					<div class="form-group">
						<label for="name" class="col-md-2 control-label">Single Service Type</label>
						<div class="col-md-10">
							<p class="tip"><input id="expedited-single-service-type" type="checkbox" name="expedited-single-service-type" <?php checked( $current_settings['expedited_single_service_type'], 'true', true ); ?>/> Skip straight to the service list if there is only one service type.</p>
						</div>
					</div>
				</div>

				<div class="panel-body">
					<div class="form-group">
						<label for="name" class="col-md-2 control-label">Low Qty of Services</label>
						<div class="col-md-10">
							<p class="tip"><input id="expedited-qty-services" type="checkbox" name="expedited-qty-services" <?php checked( $current_settings['expedited_qty_services'], 'true', true ); ?>/> Skip straight to the service list if there is less the five services.</p>
						</div>
					</div>
				</div>

				<div class="panel-body">
					<div class="form-group">
						<label for="name" class="col-md-2 control-label">Single Service</label>
						<div class="col-md-10">
							<p class="tip"><input id="expedited-single-service" type="checkbox" name="expedited-single-service" <?php checked( $current_settings['expedited_single_service'], 'true', true ); ?>/>Skip straight to the calendar if there is only one service available.</p>
						</div>
					</div>
				</div>

			</div>
		</div>
	</div>

	<div class="row start-booking-settings">
		<div class="col col-md-8 xs-col-12">
			<div class="panel panel-default">
				<div class="panel-heading">
					Additional Options
				</div>

				<div class="panel-body">
					<div class="form-group">
						<label for="name" class="col-md-2 control-label">Endorse Us</label>
						<div class="col-md-10">
							<p class="tip"><input id="endorse-us" type="checkbox" name="booking-title" <?php checked( $current_settings['endorse_us'], 'true', true ); ?>/> Display a small powered by Start Booking at the end of checkout to help spread the word.</p>
						</div>
					</div>
				</div>

				<div class="panel-body">
					<div class="form-group">
						<label for="name" class="col-md-2 control-label">Additional Data</label>
						<div class="col-md-10">
							<p class="tip"><input id="additional-data" type="checkbox" name="booking-title" <?php checked( $current_settings['allow_data_collection'], 'true', true ); ?>/> Empower the Start Booking team to make data driven decisions by sharing basic information with us. This does not contain any confidential or sensitive information.</p>
						</div>
					</div>
				</div>

			</div>
		</div>
	</div>

	<div class="row start-booking-settings">
		<div class="col col-md-8 xs-col-12">
			<div class="panel panel-default">
				<div class="panel-heading">
					Connection
				</div>

				<div class="panel-body">
					<div class="form-group">
						<label for="name" class="col-md-2 control-label">Disconnect from App</label>
						<div class="col-md-9">
							<a class="btn btn-secondary" id="disconnect_check">Disconnect</a>
						</div>
					</div>
				</div>

			</div>
		</div>
	</div>

	<div class="row start-booking-settings">
		<div class="col col-md-8 xs-col-12">
			<div class="panel panel-default">
				<div class="panel-heading">
					Disable
				</div>

				<div class="panel-body">
					<div class="form-group">
						<label for="name" class="col-md-2 control-label">Disable Booking</label>
						<div class="col-md-10">
							<p class="tip"><input id="allow-booking" type="checkbox" name="booking-title" <?php checked( $current_settings['disable_booking'], 'true', true ); ?>/> Check this if you need to temporarily disable booking on this site.</p>
						</div>
					</div>
				</div>

			</div>
		</div>
	</div>
</div>
