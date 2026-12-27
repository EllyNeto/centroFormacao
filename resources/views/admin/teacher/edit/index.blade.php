{{-- Vista: Formulário de Edição de Formador (admin/teacher/edit/index.blade.php) --}}
@extends('layout.main')

@section('title', 'Editar Formador')

@section('content')
{{-- Estrutura principal da página de edição do formador --}}
<div class="content-body">
	<div class="container-fluid">
		<div class="row">
			<div class="col-xl-12">
				<div class="akademi-card">
					<div class="akademi-card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
						<h3 class="akademi-title mb-0">Editar: {{ $teacher->name }}</h3>
						<a href="{{ route('teacher.index') }}" class="btn-orange-back">
							<i class="fa fa-arrow-left"></i> Voltar
						</a>
					</div>

					{{-- Formulário de Edição com novalidate para validação via alertas do Laravel --}}
					<form action="{{ route('teacher.update', $teacher->id) }}" method="POST" novalidate>
						@csrf
						@method('PUT')
						<div class="akademi-card-body">
							{{-- Alerta centralizado do Laravel para erros de validação dos campos --}}
							<x-alerts type="error" :errors="$errors" class="teacher-form-alert" />

							<div class="row">
								{{-- Dados do Formador --}}
								<div class="col-12">
									<div class="row">
										{{-- Nome Completo --}}
										<div class="col-md-6 mb-4">
											<label for="name" class="field-label">Nome Completo <span class="text-danger">*</span></label>
											<input type="text" name="name" id="name" class="form-control form-control-akademi @error('name') is-invalid @enderror" placeholder="Ex: Maria dos Santos" value="{{ old('name', $teacher->name) }}" required>
											@error('name')
												<div class="invalid-feedback">{{ $message }}</div>
											@enderror
										</div>

										{{-- Documento de Identificação: escolha do tipo e número do documento --}}
										@php
											$selectedDocType = old('document_type', $teacher->resolvedDocumentType());
											$docPlaceholders = [
												'bi' => 'Ex.: 007654321LA045',
												'passaporte' => 'Ex.: N1234567',
												'cartao_residencia' => 'Ex.: CR00123456',
												'cedula_pessoal' => 'Ex.: CP123456/2024',
												'carta_conducao' => 'Ex.: CC12345678',
											];
										@endphp
										<div class="col-md-6 mb-4">
											<label for="number_of_identify" class="field-label">Documento de Identificação <span class="text-danger">*</span></label>
											<div class="input-group akademi-input-group">
												<select name="document_type" id="document_type"
														class="form-select form-control-akademi @error('document_type') is-invalid @enderror"
														style="max-width: 225px;"
														aria-label="Tipo de documento de identificação"
														required>
													<option value="bi" {{ $selectedDocType === 'bi' ? 'selected' : '' }}>Bilhete de Identidade (BI)</option>
													<option value="passaporte" {{ $selectedDocType === 'passaporte' ? 'selected' : '' }}>Passaporte</option>
													<option value="cartao_residencia" {{ $selectedDocType === 'cartao_residencia' ? 'selected' : '' }}>Cartão de Residência</option>
													<option value="cedula_pessoal" {{ $selectedDocType === 'cedula_pessoal' ? 'selected' : '' }}>Cédula Pessoal</option>
													<option value="carta_conducao" {{ $selectedDocType === 'carta_conducao' ? 'selected' : '' }}>Carta de Condução</option>
												</select>
												<input type="text" name="number_of_identify" id="number_of_identify"
													   class="form-control form-control-akademi @error('number_of_identify') is-invalid @enderror"
													   placeholder="{{ $docPlaceholders[$selectedDocType] ?? 'Ex.: 007654321LA045' }}"
													   value="{{ old('number_of_identify', $teacher->number_of_identify) }}"
													   required>
											</div>
											@error('document_type')
												<div class="invalid-feedback d-block">{{ $message }}</div>
											@enderror
											@error('number_of_identify')
												<div class="invalid-feedback d-block">{{ $message }}</div>
											@enderror
										</div>

										{{-- Email --}}
										<div class="col-md-6 mb-4">
											<label for="email" class="field-label">Email <span class="text-danger">*</span></label>
											<input type="email" name="email" id="email" class="form-control form-control-akademi @error('email') is-invalid @enderror" placeholder="formador@exemplo.com" value="{{ old('email', $teacher->email) }}" required>
											@error('email')
												<div class="invalid-feedback">{{ $message }}</div>
											@enderror
										</div>

										{{-- Género --}}
										<div class="col-md-6 mb-4">
											<label for="gender" class="field-label">Género <span class="text-danger">*</span></label>
											<select name="gender" id="gender" class="form-control form-control-akademi select2-select @error('gender') is-invalid @enderror" required>
												<option value="" disabled>Seleccione o género...</option>
												<option value="Masculino" {{ old('gender', $teacher->gender) == 'Masculino' ? 'selected' : '' }}>Masculino</option>
												<option value="Feminino" {{ old('gender', $teacher->gender) == 'Feminino' ? 'selected' : '' }}>Feminino</option>
											</select>
											@error('gender')
												<div class="invalid-feedback">{{ $message }}</div>
											@enderror
										</div>

										{{-- Número de Telefone --}}
										<div class="col-md-6 mb-4">
											<label for="phone" class="field-label">Número de Telefone <span class="text-danger">*</span></label>
											<input type="text" name="phone" id="phone" class="form-control form-control-akademi @error('phone') is-invalid @enderror" placeholder="Ex: 923000000" value="{{ old('phone', $teacher->phone) }}" required>
											@error('phone')
												<div class="invalid-feedback">{{ $message }}</div>
											@enderror
										</div>

										{{-- Especialização Principal --}}
										<div class="col-md-6 mb-4">
											<label for="specialization" class="field-label">Especialização <span class="text-danger">*</span></label>
											<input type="text" name="specialization" id="specialization" class="form-control form-control-akademi @error('specialization') is-invalid @enderror" placeholder="Ex: Engenharia de Software, Contabilidade" value="{{ old('specialization', $teacher->specialization) }}" required>
											@error('specialization')
												<div class="invalid-feedback">{{ $message }}</div>
											@enderror
										</div>

										{{-- 2.ª Especialização (Opcional) --}}
										<div class="col-md-6 mb-4">
											<label for="specialization_2" class="field-label">2.ª Especialização <span class="text-muted fw-normal">(Opcional)</span></label>
											<input type="text" name="specialization_2" id="specialization_2" class="form-control form-control-akademi @error('specialization_2') is-invalid @enderror" placeholder="Ex: Redes de Computadores, Gestão de Projectos" value="{{ old('specialization_2', $teacher->specialization_2) }}">
											@error('specialization_2')
												<div class="invalid-feedback">{{ $message }}</div>
											@enderror
										</div>

										{{-- 3.ª Especialização (Opcional) --}}
										<div class="col-md-6 mb-4">
											<label for="specialization_3" class="field-label">3.ª Especialização <span class="text-muted fw-normal">(Opcional)</span></label>
											<input type="text" name="specialization_3" id="specialization_3" class="form-control form-control-akademi @error('specialization_3') is-invalid @enderror" placeholder="Ex: Cibersegurança, Análise de Dados" value="{{ old('specialization_3', $teacher->specialization_3) }}">
											@error('specialization_3')
												<div class="invalid-feedback">{{ $message }}</div>
											@enderror
										</div>
									</div>
								</div>
							</div>
						</div>

						{{-- Rodapé com Botão de Acção --}}
						<div class="akademi-card-footer d-flex justify-content-end gap-2">
							<button type="submit" class="btn btn-primary"><i class="fa fa-save me-1"></i> Guardar Alterações</button>
						</div>
					</form>
				</div>
			</div>
		</div>
	</div>
</div>

@endsection