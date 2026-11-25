// codigo en un sitio temporal temporal
//API
function constuctor(){
    this.enlance = null;
    this.secciones = null;
    this.vista = null;
    this.productos = [];

}

function inicializar(){
    fetch("http://localhost:8000/index.php?controller=product&action=api")
    .then(respuesta => respuesta.json())
    .then(r => {

        let respuesta = r;
        respuesta.forEach(e => {
            this.products.push(new Camisetas(e.id, e.nombre, e.talla, e.precio));
        })

        this.products = r;
        const tablaProducts = document.querySelector("#products");
        this.products.forEach(product => {
            const tr = document.createElement("tr");
            const td1 = document.createElement("td");
            td1.textContent = product.id;
            tr.append(td1);
            const td2 = document.createElement("td");
            td2.textContent = product.nombre;
            tr.append(td2);
            const td3 = document.createElement("td");
            td3.textContent = product.talla;
            tr.append(td3);
            const td4 = document.createElement("td");
            td4.textContent = product.precio;
            tr.append(td4);
            const td5 = document.createElement("td");
            const botonEliminar = document.createElement("button");
            botonEliminar.textContent = "Eliminar";
            botonEliminar.addEventListener("click", () => {
                product.eliminar();
            });
            td5.append(botonEliminar);
            tr.append(td5);


            tablaProducts.append(tr);
    });
})
}

this.enlance = document.querySelectorAll("a");
this.secciones = document.querySelectorAll("section");




//API
//Ejemplo pero en vez de camisetas lo tenemos que hacer con nuestros productos
 class Camisetas{
    constuctor(id, nombre, talla, precio){
        this.id = id;
        this.nombre = nombre;
        this.talla = talla;
        this.precio = precio;
    }
    eliminar(id){
        fetch("http://localhost:8000/index.php?controller=product&action=api", {
            method: "DELETE",
            //header: ....
            body: JSON.stringify(this.id)
        }        
    )
    .then(response => response.json())
    .then(response => console.log(response));
    }
}

//API
const formularioEliminarProducto = document.getElementById("eliminarProducto");
formularioEliminarProducto.addEventListener("submit", (event) => {
    event.preventDefault();
    const id = event.target[0].value;    

    fetch("http://localhost:8000/index.php?controller=product&action=api", {
            method: "DELETE",
            //header: ....
            body: JSON.stringify(id)
        }        
    )
    .then(response => response.json())
    .then(response => console.log(response));

})

