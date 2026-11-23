class Etapa {

    constructor(){
        if(!(window.File && window.FileReader && window.FileList && window.Blob)){  
            alert("Este navegador NO soporta el API File y este programa no puede funcionar correctamente");
        }

        var lector = new FileReader();

        lector.onchange = function(event){
            this.cargarArchivo();
        }

    }

    cargarArchivo(){
        this.archivo = document.getElementById("archivoXML").files[0];
        lector.readAsText(this.archivo);
        this.procesarXML();
    }

    procesarXML(){
        actualizarTitulo();

    }

    actualizarTitulo(){
        document.querySelector("h2").textContent = "Etapa " + this.numEtapa + ": " + this.salidaEtapa + " a " + this.metaEtapa + " (" + this.fechaEtapa + ")";
    }

    generarInformacionGeneral(){
        
    }

}