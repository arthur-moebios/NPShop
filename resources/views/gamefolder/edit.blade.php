{{Form::model($gamefolder,array('route' => array('gamefolder.update', $gamefolder->id),'method'=>'put','files' => true,'enctype'=>'multipart/form-data', 'id'=>'frm'))}}
<div class="row">
	<div class="col-6">
		<div class="form-group">
			{{Form::label('name', 'Nome da Pasta (Escolha o que quiser)',['class'=>'form-label']) }}
			{{ Form::text('name', null,array('class' => 'form-control frm-control-line','required'=>'required')) }}
		</div>
	</div>
	<div class="col-6">
		<div class="form-group">
			{{Form::label('description','Descrição (Ex: NSP)',['class'=>'form-label']) }}
			{{ Form::text('description', null,array('class' => 'form-control frm-control-line','required'=>'required')) }}
		</div>
	</div>
	<div class="col-12">
		<div class="form-group">
			{{Form::label('folderid', 'ID da Pasta (Copie do Link da Pasta)',['class'=>'form-label']) }}
			{{ Form::text('folderid', null,array('class' => 'form-control frm-control-line','required'=>'required')) }}
		</div>
	</div>
</div>
<div class="modal-footer">
	<button type="button" class="btn btn-light-danger text-danger font-weight-medium waves-effect text-start" data-bs-dismiss="modal">Fechar
	</button>
	<button type="button" class="btn btn-info text-white font-weight-medium waves-effect text-start" onclick="event.preventDefault(); $(this.form).submit();" data-bs-dismiss="modal">Salvar
	</button>
</div>
{{Form::close()}}
