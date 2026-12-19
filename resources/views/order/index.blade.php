@extends('layouts.admin')
@section('title')
	Pagamentos
@endsection
@section('content')
	<div class="row">
		<div class="col-xl-12">
			<div class="card">
				<h5 class="card-title">Pagamentos efetuados</h5>
				<div class="card-body mt-4">
					<div class="position-relative">
						<div class="table-responsive">
							<table id="scroll_ver_hor" data-order='[[ 1, "asc" ]]' class="table table-striped table-bordered display nowrap" style="width: 100%">
								<thead>
									<tr>
										<th>Pedido</th>
										<th>Data</th>
										<th>Nome</th>
										<th>Plano</th>
										<th>Preço</th>
										<th>Forma de Pagamento</th>
										<th>Status</th>
									</tr>
								</thead>
								<tbody>
									@foreach($orders as $order)
										<tr>
											<td>{{$order->order_id}}</td>
											<td>{{$order->created_at->format('d-m-Y')}}</td>
											<td>{{$order->name}}</td>
											<td>{{$order->plan_name}}</td>
											<td>{{\App\Models\Utility::priceFormat($order->price)}}</td>
											<td>{{$order->payment_type}}</td>

											<td>
												@if($order->payment_status == 'succeeded')
													<span class="badge bg-success">Processado</span>
												@else
													<span class="badge bg-danger">Cancelado</span>
												@endif
											</td>
										</tr>
									@endforeach
								</tbody>
							</table>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
@endsection

